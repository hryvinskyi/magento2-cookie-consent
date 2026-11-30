<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Overview;

/**
 * The UTC days of a period, each as the unix seconds of its 00:00
 */
class PeriodDays
{
    public const SECONDS_PER_DAY = 86400;

    /**
     * Refuse a day that is not 00:00 UTC, or a period that runs backwards
     *
     * @param int $firstDay
     * @param int $lastDay
     * @return void
     * @throws \InvalidArgumentException
     */
    public function check(int $firstDay, int $lastDay): void
    {
        if ($firstDay % self::SECONDS_PER_DAY !== 0 || $lastDay % self::SECONDS_PER_DAY !== 0) {
            throw new \InvalidArgumentException('A day of a period is given as 00:00 UTC.');
        }
        if ($lastDay < $firstDay) {
            throw new \InvalidArgumentException('A period cannot end before it begins.');
        }
    }

    /**
     * Every day of the period, oldest first
     *
     * @param int $firstDay 00:00 UTC
     * @param int $lastDay 00:00 UTC
     * @return list<int>
     * @throws \InvalidArgumentException for a day that is not 00:00 UTC, or a period that runs backwards
     */
    public function days(int $firstDay, int $lastDay): array
    {
        $this->check($firstDay, $lastDay);

        return range($firstDay, $lastDay, self::SECONDS_PER_DAY);
    }
}
