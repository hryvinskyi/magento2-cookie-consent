<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\AdviceOutcome;
use Hryvinskyi\CookieConsent\Api\Data\AdvisingReportInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\ObservationRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Psr\Clock\ClockInterface;

/**
 * Walks the due observations page by page, asks each due advisor in pool order, then decides on the observation
 *
 * The day is the UTC day the pass started on. An observation counts as looked at once an advisor was called about
 * it. A pass that reached its limit asks for one more due observation before it says so: with none left, it is
 * done. One the pass has looked at, or skipped because it is no longer waiting, is not picked again in the same pass,
 * so a pass ends even when an advisor's answer could not be recorded. An advisor that answers unavailable is not
 * asked again in the pass: it would answer the same for every observation.
 *
 * Once an observation's due advisors were asked, the suggestion policy decides on it with the pass's facts: it is
 * declared, closed or left waiting. Unless the time ran out, the pass then sweeps the observations no advisor was
 * due for, which are still waiting for a day, a cap or a setting to change. The decisions call no advisor, and
 * each declaration is its own transaction, committed before the next advisor is called.
 *
 * @phpstan-type AdviceResult array{looked: int, stored: int, declared: int, stoppedBy: string, decided: list<int>}
 */
class AdvisingPass implements AdvisingPassInterface
{
    /**
     * Each outcome to what it does to the pass: the suggestions it adds, and whether it silences the advisor
     */
    private const EFFECTS = [
        'suggested' => ['stored' => 1, 'silences' => false],
        'nothing' => ['stored' => 0, 'silences' => false],
        'unavailable' => ['stored' => 0, 'silences' => true],
    ];

    /**
     * @param AdvisorPoolInterface $pool
     * @param DueObservationsInterface $due
     * @param ObservationRepositoryInterface $observations
     * @param SuggestionStoreInterface $store
     * @param AdvisorConsultationInterface $consultation
     * @param ClockInterface $clock
     * @param AdvisingReportFactoryInterface $reports
     * @param PolicyFactsFactoryInterface $facts
     * @param SuggestionDecisionInterface $decision
     * @param DecisionSweepInterface $sweep
     */
    public function __construct(
        private readonly AdvisorPoolInterface $pool,
        private readonly DueObservationsInterface $due,
        private readonly ObservationRepositoryInterface $observations,
        private readonly SuggestionStoreInterface $store,
        private readonly AdvisorConsultationInterface $consultation,
        private readonly ClockInterface $clock,
        private readonly AdvisingReportFactoryInterface $reports,
        private readonly PolicyFactsFactoryInterface $facts,
        private readonly SuggestionDecisionInterface $decision,
        private readonly DecisionSweepInterface $sweep
    ) {
    }

    /**
     * @inheritDoc
     */
    public function run(int $limit, int $seconds, ?int $observationId): AdvisingReportInterface
    {
        $started = $this->clock->now()->getTimestamp();
        $deadline = $started + $seconds;
        $today = gmdate('Y-m-d', $started);
        $facts = $this->facts->create($today);

        $advised = $this->advise($limit, $deadline, $today, $observationId, $facts);
        $declared = $advised['declared'];
        $stoppedBy = $advised['stoppedBy'];
        if ($stoppedBy !== AdvisingReportInterface::STOPPED_TIME) {
            $swept = $this->sweep->sweep($deadline, $observationId, $facts, $advised['decided']);
            $declared += $swept['declared'];
            $stoppedBy = $swept['outOfTime'] ? AdvisingReportInterface::STOPPED_TIME : $stoppedBy;
        }

        return $this->reports->create($advised['looked'], $advised['stored'], $stoppedBy, $declared);
    }

    /**
     * Ask the due advisors about the due observations, deciding on each after its advisors answered
     *
     * @param int $limit
     * @param int $deadline
     * @param string $today
     * @param int|null $observationId
     * @param PolicyFacts $facts
     * @return AdviceResult
     */
    private function advise(int $limit, int $deadline, string $today, ?int $observationId, PolicyFacts $facts): array
    {
        $advisors = $this->pool->advisors();
        $limits = $this->pool->maxAttempts();
        $silenced = [];
        $seen = [];
        $decided = [];
        $looked = 0;
        $stored = 0;
        $declared = 0;

        while (true) {
            $active = array_diff_key($limits, $silenced);
            $ids = $this->next($observationId, $active, $today, $seen, max(1, $limit - $looked));
            if ($ids === []) {
                return $this->result($looked, $stored, $declared, AdvisingReportInterface::STOPPED_DONE, $decided);
            }
            if ($looked >= $limit) {
                return $this->result($looked, $stored, $declared, AdvisingReportInterface::STOPPED_LIMIT, $decided);
            }

            foreach ($ids as $id) {
                $seen[] = $id;
                $observation = $this->waiting($id);
                if ($observation === null) {
                    continue;
                }

                $called = false;
                $due = $this->store->dueAdvisors($id, array_diff_key($limits, $silenced), $today);
                foreach ($due as $code) {
                    if ($this->clock->now()->getTimestamp() >= $deadline) {
                        return $this->result(
                            $looked + ($called ? 1 : 0),
                            $stored,
                            $declared,
                            AdvisingReportInterface::STOPPED_TIME,
                            $decided
                        );
                    }
                    $called = true;
                    $effect = $this->effect(
                        $this->consultation->consult($code, $advisors[$code], $observation, $today)
                    );
                    $stored += $effect['stored'];
                    if ($effect['silences']) {
                        $silenced[$code] = true;
                    }
                }
                $looked += $called ? 1 : 0;

                $decided[] = $id;
                if ($this->decision->act($observation, $facts)) {
                    ++$declared;
                }
            }
        }
    }

    /**
     * What the advisors' walk ends with
     *
     * @param int $looked
     * @param int $stored
     * @param int $declared
     * @param string $stoppedBy
     * @param list<int> $decided
     * @return AdviceResult
     */
    private function result(int $looked, int $stored, int $declared, string $stoppedBy, array $decided): array
    {
        return [
            'looked' => $looked,
            'stored' => $stored,
            'declared' => $declared,
            'stoppedBy' => $stoppedBy,
            'decided' => $decided,
        ];
    }

    /**
     * The next observations to look at
     *
     * @param int|null $observationId
     * @param array<string,int> $active the advisors still asked in this pass, to their attempt limits
     * @param string $today
     * @param list<int> $seen
     * @param int $remaining
     * @return list<int>
     */
    private function next(?int $observationId, array $active, string $today, array $seen, int $remaining): array
    {
        if ($active === []) {
            return [];
        }
        if ($observationId !== null) {
            return in_array($observationId, $seen, true) ? [] : [$observationId];
        }

        return $this->due->page($active, $today, $seen, min($remaining, DueObservationsInterface::MAX_PAGE));
    }

    /**
     * The observation, when it exists and is still waiting
     *
     * @param int $id
     * @return ObservationInterface|null
     */
    private function waiting(int $id): ?ObservationInterface
    {
        try {
            $observation = $this->observations->getById($id);
        } catch (NoSuchEntityException) {
            return null;
        }

        return $observation->getStatus() === ObservationStatus::Waiting ? $observation : null;
    }

    /**
     * What an outcome does to the pass
     *
     * The map holds every outcome; static analysis refuses it the day an outcome is added without its entry.
     *
     * @param AdviceOutcome $outcome
     * @return array{stored: int, silences: bool}
     */
    private function effect(AdviceOutcome $outcome): array
    {
        return self::EFFECTS[$outcome->value];
    }
}
