<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

/**
 * The consent lifetime a setting may hold: a whole number of days from 1 to 400
 *
 * Browsers keep a cookie for 400 days at most, so a longer lifetime would outlive the cookie that carries the
 * consent. The settings form refuses what this refuses, and the settings reader reads it as the default, so the two
 * cannot disagree.
 */
class LifetimeRange
{
    public const MIN_DAYS = 1;
    public const MAX_DAYS = 400;
    public const DEFAULT_DAYS = 365;

    /**
     * The lifetimes the settings offer, as months → the days stored for them
     *
     * Every one stays within the 400 days a browser keeps a cookie: 6 months is 183 days, 12 months 365, 13 months
     * 395.
     *
     * @var array<int, int>
     */
    public const DAYS_BY_MONTHS = [6 => 183, 12 => 365, 13 => 395];

    /**
     * The days a stored value says; null when it is not a whole number in range
     *
     * Accepts an integer, or a string of decimal digits with surrounding whitespace.
     *
     * @param mixed $value
     * @return int|null
     */
    public function days(mixed $value): ?int
    {
        if (is_string($value)) {
            $value = trim($value);
            if ($value === '' || !ctype_digit($value) || strlen($value) > 3) {
                return null;
            }
            $value = (int) $value;
        }
        if (!is_int($value) || $value < self::MIN_DAYS || $value > self::MAX_DAYS) {
            return null;
        }

        return $value;
    }
}
