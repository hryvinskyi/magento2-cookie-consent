<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Model\Suggestion\DueObservationsInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\DueRule;

/**
 * Picks the due observations from the inbox fake and the suggestion table fake by the due rule, in the query's order
 */
class DueObservationsFake implements DueObservationsInterface
{
    /**
     * Every page asked for: the advisors, the excluded ids and the limit
     *
     * @var list<array{advisors: array<string, int>, excluded: list<int>, limit: int}>
     */
    public array $pages = [];

    public function __construct(
        private readonly Observations $observations,
        private readonly SuggestionTableFake $table,
        private readonly DueRule $rule = new DueRule()
    ) {
    }

    public function page(array $maxAttempts, string $today, array $excluded, int $limit): array
    {
        $this->pages[] = ['advisors' => $maxAttempts, 'excluded' => $excluded, 'limit' => $limit];
        if ($maxAttempts === [] || $limit <= 0) {
            return [];
        }

        $due = array_filter(
            $this->observations->byId,
            fn (ObservationInterface $observation): bool => $observation->getStatus() === ObservationStatus::Waiting
                && !in_array($observation->getId(), $excluded, true)
                && $this->anyDue($observation->getId(), $maxAttempts, $today)
        );
        usort(
            $due,
            static fn (ObservationInterface $one, ObservationInterface $other): int => [
                $one->getEvidence() === Evidence::Server ? 0 : 1,
                -$one->getDaysSeen(),
                $one->getId(),
            ] <=> [
                $other->getEvidence() === Evidence::Server ? 0 : 1,
                -$other->getDaysSeen(),
                $other->getId(),
            ]
        );

        return array_map(
            static fn (ObservationInterface $observation): int => $observation->getId(),
            array_slice($due, 0, min($limit, self::MAX_PAGE))
        );
    }

    /**
     * @param array<string, int> $maxAttempts
     */
    private function anyDue(int $observationId, array $maxAttempts, string $today): bool
    {
        $asked = [];
        foreach ($this->table->asked($observationId) as $row) {
            $asked[$row['advisor']] = $row;
        }
        foreach ($maxAttempts as $advisor => $limit) {
            if ($this->rule->isDue($asked[$advisor] ?? null, $limit, $today)) {
                return true;
            }
        }

        return false;
    }
}
