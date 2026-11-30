<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Statistics;

use Hryvinskyi\CookieConsent\Api\ConsentStatisticsInterface;

/**
 * Checks statistics ranges by the calendar: a day must exist, not merely match the form
 */
class DayRange implements DayRangeInterface
{
    private const DAY_PATTERN = '/^(\d{4})-(\d{2})-(\d{2})$/D';
    private const SECONDS_PER_DAY = 86400;

    /**
     * @inheritDoc
     */
    public function check(string $from, string $to): void
    {
        $span = intdiv($this->start($to) - $this->start($from), self::SECONDS_PER_DAY);
        if ($span < 0) {
            throw new \InvalidArgumentException(
                sprintf('The statistics range from %s to %s runs backwards.', $from, $to)
            );
        }
        if ($span > ConsentStatisticsInterface::MAX_RANGE_DAYS) {
            throw new \InvalidArgumentException(sprintf(
                'The statistics range from %s to %s spans %d days; at most %d are allowed.',
                $from,
                $to,
                $span,
                ConsentStatisticsInterface::MAX_RANGE_DAYS
            ));
        }
    }

    /**
     * @inheritDoc
     */
    public function start(string $day): int
    {
        if (preg_match(self::DAY_PATTERN, $day, $parts) !== 1
            || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
        ) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a day written YYYY-MM-DD.', $day));
        }

        return (int) gmmktime(0, 0, 0, (int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
