<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture;

use Hryvinskyi\CookieConsent\Model\Suggestion\DueObservations;
use Hryvinskyi\CookieConsent\Model\Suggestion\DueObservationsInterface;

/**
 * The real due query, kept to the observations a test made
 *
 * A run with automatic declaration may declare or remove what it decides on; the sandbox's own waiting
 * observations are passed over — added to the ids not picked, a page at a time — so the test changes none of them.
 * The query's order and paging stay the real ones.
 */
class TestDueObservations implements DueObservationsInterface
{
    /**
     * @param DueObservations $due
     * @param TestObservationIds $ids
     */
    public function __construct(
        private readonly DueObservations $due,
        private readonly TestObservationIds $ids
    ) {
    }

    /**
     * @inheritDoc
     */
    public function page(array $maxAttempts, string $today, array $excluded, int $limit): array
    {
        while (true) {
            $page = $this->due->page($maxAttempts, $today, $excluded, $limit);
            if ($page === []) {
                return [];
            }
            $mine = $this->ids->only($page);
            if ($mine !== []) {
                return $mine;
            }
            $excluded = array_merge($excluded, $page);
        }
    }
}
