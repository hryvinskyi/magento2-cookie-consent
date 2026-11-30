<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status;

use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Psr\Clock\ClockInterface;

/**
 * Words the day through the platform's time zone and locale
 */
class DateWording implements DateWordingInterface
{
    private const THIS_YEAR = 'd MMMM';
    private const OTHER_YEAR = 'd MMMM y';

    /**
     * @param TimezoneInterface $timezone
     * @param ClockInterface $clock
     */
    public function __construct(
        private readonly TimezoneInterface $timezone,
        private readonly ClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function day(int $at): string
    {
        $date = $this->timezone->date($at);
        $sameYear = $date->format('Y') === $this->timezone->date($this->clock->now()->getTimestamp())->format('Y');

        return $this->timezone->formatDateTime(
            $date,
            \IntlDateFormatter::LONG,
            \IntlDateFormatter::NONE,
            null,
            null,
            $sameYear ? self::THIS_YEAR : self::OTHER_YEAR
        );
    }
}
