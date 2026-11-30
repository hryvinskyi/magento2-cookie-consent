<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Overview;

/**
 * One bucket per day of the period
 */
class DayBuckets implements BucketSplitterInterface
{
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
        $buckets = [];
        foreach ($this->periodDays->days($firstDay, $lastDay) as $day) {
            $buckets[] = [$day, $day];
        }

        return $buckets;
    }
}
