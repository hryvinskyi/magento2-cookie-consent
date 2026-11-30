<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Overview;

/**
 * One bucket per ISO week, Monday to Sunday in UTC, cut to the period
 *
 * A week the period begins or ends inside is a bucket of its own, holding only the period's days of it. A week
 * that runs over the turn of a year stays one bucket.
 */
class WeekBuckets implements BucketSplitterInterface
{
    private const DAYS_PER_WEEK = 7;

    /**
     * @param PeriodDays $periodDays
     */
    public function __construct(private readonly PeriodDays $periodDays)
    {
    }

    /**
     * @inheritDoc
     */
    public function split(int $firstDay, int $lastDay): array
    {
        $this->periodDays->check($firstDay, $lastDay);

        $buckets = [];
        $start = $firstDay;
        while ($start <= $lastDay) {
            $sunday = $start + (self::DAYS_PER_WEEK - $this->isoWeekday($start)) * PeriodDays::SECONDS_PER_DAY;
            $end = min($sunday, $lastDay);
            $buckets[] = [$start, $end];
            $start = $end + PeriodDays::SECONDS_PER_DAY;
        }

        return $buckets;
    }

    /**
     * The ISO day of the week of a UTC day: 1 for Monday to 7 for Sunday
     *
     * @param int $day 00:00 UTC
     * @return int
     */
    private function isoWeekday(int $day): int
    {
        return (int) gmdate('N', $day);
    }
}
