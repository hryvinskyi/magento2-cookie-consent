<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

/**
 * The values the advising run's settings may hold, and what each reads as otherwise
 *
 * The one place the bounds are written: the settings form refuses what this refuses, and the settings reader reads
 * it as the default, so the two cannot disagree. The bounds of automatic declaration are the loosest it may ever
 * be: a threshold below 0.5 or a minimum of distinct days below 1 cannot be stored and is never read.
 */
class SuggestionSettingsRange
{
    /** How many observations one advising run looks at, at most */
    public const RUN_LIMIT = 'run_limit';

    /** How many seconds one advising run may call advisors for */
    public const RUN_SECONDS = 'run_seconds';

    /** On how many distinct days a name must have been seen before it is declared without a person */
    public const MIN_DAYS = 'min_days';

    /** How many trackers one advising run may declare without a person */
    public const RUN_CAP = 'run_cap';

    /** How many trackers one UTC day may see declared without a person */
    public const DAY_CAP = 'day_cap';

    /** The lowest confidence the threshold of automatic declaration may be set to */
    public const THRESHOLD_MIN = 0.5;

    /** The highest confidence the threshold of automatic declaration may be set to */
    public const THRESHOLD_MAX = 1.0;

    /** The threshold of automatic declaration when nothing within its bounds is stored */
    public const THRESHOLD_DEFAULT = 0.85;

    /**
     * Setting → its bounds and its default
     *
     * @var array<string, array{min: int, max: int, default: int}>
     */
    private const BOUNDS = [
        self::RUN_LIMIT => ['min' => 1, 'max' => 1000, 'default' => 50],
        self::RUN_SECONDS => ['min' => 5, 'max' => 300, 'default' => 50],
        self::MIN_DAYS => ['min' => 1, 'max' => 30, 'default' => 2],
        self::RUN_CAP => ['min' => 0, 'max' => 100, 'default' => 5],
        self::DAY_CAP => ['min' => 0, 'max' => 1000, 'default' => 20],
    ];

    /** More digits than the largest bound has; a longer string is out of range without being read */
    private const MAX_DIGITS = 5;

    /** A threshold as it may be written: a whole number or a decimal of at most three places, nothing else */
    private const THRESHOLD_GRAMMAR = '/^[0-9](?:\.[0-9]{1,3})?$/';

    /**
     * The whole number a stored value says, when it lies within the setting's bounds; null otherwise
     *
     * Accepts an integer, or a string of decimal digits with surrounding whitespace.
     *
     * @param string $setting one of the whole-number settings
     * @param mixed $value
     * @return int|null
     * @throws \InvalidArgumentException the setting is none of them
     */
    public function value(string $setting, mixed $value): ?int
    {
        $bounds = $this->bounds($setting);
        if (is_string($value)) {
            $value = trim($value);
            if ($value === '' || !ctype_digit($value) || strlen($value) > self::MAX_DIGITS) {
                return null;
            }
            $value = (int) $value;
        }
        if (!is_int($value) || $value < $bounds['min'] || $value > $bounds['max']) {
            return null;
        }

        return $value;
    }

    /**
     * The smallest value the setting may hold
     *
     * @param string $setting one of the whole-number settings
     * @return int
     * @throws \InvalidArgumentException the setting is none of them
     */
    public function minimum(string $setting): int
    {
        return $this->bounds($setting)['min'];
    }

    /**
     * The largest value the setting may hold
     *
     * @param string $setting one of the whole-number settings
     * @return int
     * @throws \InvalidArgumentException the setting is none of them
     */
    public function maximum(string $setting): int
    {
        return $this->bounds($setting)['max'];
    }

    /**
     * What the setting reads as when nothing in its bounds is stored
     *
     * @param string $setting one of the whole-number settings
     * @return int
     * @throws \InvalidArgumentException the setting is none of them
     */
    public function default(string $setting): int
    {
        return $this->bounds($setting)['default'];
    }

    /**
     * The confidence a stored threshold says, when it lies from 0.5 to 1; null otherwise
     *
     * Accepts a number, or a string of a digit with up to three decimal places and surrounding whitespace: a
     * confidence is kept to the thousandth, so a finer threshold could not be told apart from its neighbour.
     *
     * @param mixed $value
     * @return float|null
     */
    public function threshold(mixed $value): ?float
    {
        if (is_string($value)) {
            $value = trim($value);
            if (preg_match(self::THRESHOLD_GRAMMAR, $value) !== 1) {
                return null;
            }
            $value = (float) $value;
        }
        if (is_int($value)) {
            $value = (float) $value;
        }
        if (!is_float($value) || !is_finite($value)) {
            return null;
        }
        $value = round($value, 3);

        return $value >= self::THRESHOLD_MIN && $value <= self::THRESHOLD_MAX ? $value : null;
    }

    /**
     * The bounds of a setting; a setting this class does not know fails loudly
     *
     * @param string $setting
     * @return array{min: int, max: int, default: int}
     * @throws \InvalidArgumentException
     */
    private function bounds(string $setting): array
    {
        return self::BOUNDS[$setting]
            ?? throw new \InvalidArgumentException('The suggestions have no whole-number setting of that name.');
    }
}
