<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * The visits per day, by kind, while visit counting is on
 *
 * The counts are estimates: only browsers in the observation sample report a visit, and each report is counted as
 * the visits that sample stands for (one report at a sample of 0.1 counts ten). Every count browsers report rests
 * on that one sample, so a share of visits is a ratio of two estimates scaled alike. A day is the UTC date on which
 * the server took the report. The numbers hold no personal data and outlive the stores they name; test requests
 * are never counted.
 *
 * A figure shown "of visits" over a period is only honest when counting ran the whole period: a reader asks
 * {@see self::isCountedThroughout()} and falls back to its other basis when the answer is false.
 *
 * Days are written `YYYY-MM-DD`; a range includes both its days, runs forward and spans at most
 * {@see ConsentStatisticsInterface::MAX_RANGE_DAYS} days between its first and its last day. A day without a count
 * is absent from the answer, not zero.
 *
 * @api
 */
interface VisitStatisticsInterface
{
    /**
     * When visit counting was last switched on, in unix seconds; null while it is off
     *
     * Null as well when counting is on but the moment it was switched on is not known, as when the setting was
     * written without the configuration form: no period then counts as counted throughout.
     *
     * @return int|null
     */
    public function countingSince(): ?int;

    /**
     * Whether visits were counted over the whole range
     *
     * True when counting is on and was switched on no later than 00:00 UTC of the first day.
     *
     * @param string $from first day, YYYY-MM-DD
     * @param string $to last day, YYYY-MM-DD
     * @return bool
     * @throws \InvalidArgumentException when a day is not a date, the range runs backwards or spans too many days
     */
    public function isCountedThroughout(string $from, string $to): bool;

    /**
     * The visits of each day in the range, by kind
     *
     * @param string $from first day, YYYY-MM-DD
     * @param string $to last day, YYYY-MM-DD
     * @param int|null $storeId one store view; null adds every store view up
     * @return array<string, array<string, int>> day → visit kind value → visits, both in ascending order
     * @throws \InvalidArgumentException when a day is not a date, the range runs backwards or spans too many days
     */
    public function visitsPerDay(string $from, string $to, ?int $storeId = null): array;

    /**
     * The visits in the range of each store view, by kind
     *
     * @param string $from first day, YYYY-MM-DD
     * @param string $to last day, YYYY-MM-DD
     * @return array<int, array<string, int>> store view id → visit kind value → visits, both in ascending order
     * @throws \InvalidArgumentException when a day is not a date, the range runs backwards or spans too many days
     */
    public function visitsPerStore(string $from, string $to): array;
}
