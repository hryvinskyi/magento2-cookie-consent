<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * The consent numbers per day: how many decisions were recorded, by method, and how many of the decisions with a
 * choice granted each category
 *
 * The numbers are counted from the consent records by a background job, a few minutes behind the records, and
 * they are history: deleting a record later (by the retention, by an erasure) does not change them. A day is the
 * UTC date on which the server recorded the decision. The numbers hold no personal data and outlive the stores and
 * categories they name. The essential category is counted like any other.
 *
 * Days are written `YYYY-MM-DD`; a range includes both its days, runs forward and spans at most 366 days between
 * its first and its last day. A day without a decision is absent from the answer, not zero.
 *
 * @api
 */
interface ConsentStatisticsInterface
{
    /** How many days may lie between the first and the last day of a range */
    public const MAX_RANGE_DAYS = 366;

    /**
     * The decisions of each day in the range, by method
     *
     * @param string $from first day, YYYY-MM-DD
     * @param string $to last day, YYYY-MM-DD
     * @param int|null $storeId one store view; null adds every store view up
     * @return array<string, array<string, int>> day → decision method value → count, both in ascending order
     * @throws \InvalidArgumentException when a day is not a date, the range runs backwards or spans too many days
     */
    public function decisionsPerDay(string $from, string $to, ?int $storeId = null): array;

    /**
     * The decisions with a choice of each day in the range that granted each category
     *
     * Only accept all, an own choice and reject all are counted; what a withdrawal or a privacy signal carries is
     * not, so a category's count never exceeds the decisions with a choice of its day.
     *
     * @param string $from first day, YYYY-MM-DD
     * @param string $to last day, YYYY-MM-DD
     * @param int|null $storeId one store view; null adds every store view up
     * @return array<string, array<string, int>> day → category code → count, both in ascending order
     * @throws \InvalidArgumentException when a day is not a date, the range runs backwards or spans too many days
     */
    public function grantsPerDay(string $from, string $to, ?int $storeId = null): array;
}
