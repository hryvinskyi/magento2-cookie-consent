<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Document\Adapter;

use Hryvinskyi\CookieConsent\Model\Document\TimeFormatterInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

/**
 * Times in one reader's locale and time zone, through the platform's date formatter
 *
 * The day is the locale's long date, the time the locale's medium time, which is to the second. The offset is read
 * from the zone at that moment, so summer time shows as it was then.
 */
class ZonedTimeFormatter implements TimeFormatterInterface
{
    private const OFFSET_PATTERN = 'xxx';
    private const UTC = 'UTC';

    /**
     * @param TimezoneInterface $timezones
     * @param string $locale
     * @param string $timezone
     */
    public function __construct(
        private readonly TimezoneInterface $timezones,
        private readonly string $locale,
        private readonly string $timezone
    ) {
    }

    /**
     * @inheritDoc
     */
    public function dateTime(int $at): string
    {
        return $this->date($at) . ', ' . $this->format($at, \IntlDateFormatter::NONE, \IntlDateFormatter::MEDIUM);
    }

    /**
     * @inheritDoc
     */
    public function date(int $at): string
    {
        return $this->format($at, \IntlDateFormatter::LONG, \IntlDateFormatter::NONE);
    }

    /**
     * @inheritDoc
     */
    public function offset(int $at): string
    {
        $offset = $this->format($at, \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, self::OFFSET_PATTERN);
        if (preg_match('/^([+-])(\d{2}):(\d{2})$/', $offset, $parts) !== 1) {
            return self::UTC . $offset;
        }
        $hours = (int) $parts[2];
        $minutes = (int) $parts[3];
        if ($hours === 0 && $minutes === 0) {
            return self::UTC;
        }

        return self::UTC . $parts[1] . $hours . ($minutes === 0 ? '' : ':' . $parts[3]);
    }

    /**
     * The moment formatted in the reader's locale and zone
     *
     * @param int $at
     * @param int $dateType
     * @param int $timeType
     * @param string|null $pattern
     * @return string
     */
    private function format(int $at, int $dateType, int $timeType, ?string $pattern = null): string
    {
        return $this->timezones->formatDateTime(
            '@' . $at,
            $dateType,
            $timeType,
            $this->locale,
            $this->timezone,
            $pattern
        );
    }
}
