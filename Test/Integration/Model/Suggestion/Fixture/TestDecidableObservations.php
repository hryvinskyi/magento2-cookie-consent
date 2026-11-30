<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture;

use Hryvinskyi\CookieConsent\Model\Suggestion\DecidableObservations;
use Hryvinskyi\CookieConsent\Model\Suggestion\DecidableObservationsInterface;

/**
 * The real query of observations to decide on again, kept to the observations a test made, the way
 * TestDueObservations keeps the due query to them
 */
class TestDecidableObservations implements DecidableObservationsInterface
{
    /**
     * @param DecidableObservations $decidable
     * @param TestObservationIds $ids
     */
    public function __construct(
        private readonly DecidableObservations $decidable,
        private readonly TestObservationIds $ids
    ) {
    }

    /**
     * @inheritDoc
     */
    public function page(int $minDays, array $excluded, int $limit): array
    {
        while (true) {
            $page = $this->decidable->page($minDays, $excluded, $limit);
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
