<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Statistics;

/**
 * The days a statistics reader is asked about: UTC dates written `YYYY-MM-DD`, in ranges that include both their
 * days, run forward and span at most {@see \Hryvinskyi\CookieConsent\Api\ConsentStatisticsInterface::MAX_RANGE_DAYS}
 * days between the first and the last
 */
interface DayRangeInterface
{
    /**
     * Refuse a range whose days are not dates, that runs backwards or spans too many days
     *
     * @param string $from first day, YYYY-MM-DD
     * @param string $to last day, YYYY-MM-DD
     * @return void
     * @throws \InvalidArgumentException
     */
    public function check(string $from, string $to): void;

    /**
     * The unix time of 00:00 UTC of a day
     *
     * @param string $day YYYY-MM-DD
     * @return int
     * @throws \InvalidArgumentException when the text is not a date in that form
     */
    public function start(string $day): int;
}
