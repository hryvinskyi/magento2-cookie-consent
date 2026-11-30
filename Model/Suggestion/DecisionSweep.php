<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\ObservationRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Psr\Clock\ClockInterface;

/**
 * Pages through the observations that could be declared without a person and decides on each
 *
 * An observation is decided on at most once a run: each one picked joins the ids not picked again, so the sweep
 * ends even when a decision changes nothing.
 *
 * @phpstan-import-type SweepResult from DecisionSweepInterface
 */
class DecisionSweep implements DecisionSweepInterface
{
    /**
     * @param DecidableObservationsInterface $decidable
     * @param ObservationRepositoryInterface $observations
     * @param SuggestionDecisionInterface $decision
     * @param ClockInterface $clock
     */
    public function __construct(
        private readonly DecidableObservationsInterface $decidable,
        private readonly ObservationRepositoryInterface $observations,
        private readonly SuggestionDecisionInterface $decision,
        private readonly ClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function sweep(int $deadline, ?int $observationId, PolicyFacts $facts, array $decided): array
    {
        $declared = 0;
        if (!$facts->isAutoDeclare()) {
            return ['declared' => $declared, 'outOfTime' => false];
        }

        while (!$facts->isCapReached()) {
            $ids = $this->next($observationId, $facts, $decided);
            if ($ids === []) {
                break;
            }
            foreach ($ids as $id) {
                if ($this->clock->now()->getTimestamp() >= $deadline) {
                    return ['declared' => $declared, 'outOfTime' => true];
                }
                if ($facts->isCapReached()) {
                    break 2;
                }
                $decided[] = $id;
                $observation = $this->waiting($id);
                if ($observation !== null && $this->decision->act($observation, $facts)) {
                    ++$declared;
                }
            }
        }

        return ['declared' => $declared, 'outOfTime' => false];
    }

    /**
     * The next observations to decide on
     *
     * @param int|null $observationId
     * @param PolicyFacts $facts
     * @param list<int> $decided
     * @return list<int>
     */
    private function next(?int $observationId, PolicyFacts $facts, array $decided): array
    {
        if ($observationId !== null) {
            return in_array($observationId, $decided, true) ? [] : [$observationId];
        }

        return $this->decidable->page($facts->getMinDays(), $decided, DueObservationsInterface::MAX_PAGE);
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
}
