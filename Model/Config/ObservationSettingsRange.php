<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

/**
 * The whole numbers the inbox's settings may hold, and what each reads as otherwise
 *
 * The one place the bounds are written: the settings form refuses what this refuses, and the settings reader reads
 * it as the default, so the two cannot disagree.
 */
class ObservationSettingsRange
{
    /** How many waiting observations the inbox holds at most */
    public const CAP = 'cap';

    /** After how many days without a sighting a waiting observation is deleted */
    public const KEEP_DAYS = 'keep_days';

    /** How many reports one browser may send in a minute; 0 is no limit */
    public const CLIENT_LIMIT_PER_MINUTE = 'client_limit_per_minute';

    /** How many reports a store view may receive in a minute from all browsers together; 0 is no limit */
    public const STORE_LIMIT_PER_MINUTE = 'store_limit_per_minute';

    /**
     * Setting → its bounds and its default
     *
     * @var array<string, array{min: int, max: int, default: int}>
     */
    private const BOUNDS = [
        self::CAP => ['min' => 100, 'max' => 10000, 'default' => 1000],
        self::KEEP_DAYS => ['min' => 1, 'max' => 365, 'default' => 30],
        self::CLIENT_LIMIT_PER_MINUTE => ['min' => 0, 'max' => 1000, 'default' => 6],
        self::STORE_LIMIT_PER_MINUTE => ['min' => 0, 'max' => 100000, 'default' => 120],
    ];

    /**
     * The digits a stored string may have, or as many as the setting's largest value has where that is more; a
     * longer string is out of range without being read
     */
    private const MAX_DIGITS = 5;

    /**
     * The whole number a stored value says, when it lies within the setting's bounds; null otherwise
     *
     * Accepts an integer, or a string of decimal digits with surrounding whitespace.
     *
     * @param string $setting one of the setting constants of this class
     * @param mixed $value
     * @return int|null
     * @throws \InvalidArgumentException the setting is none of them
     */
    public function value(string $setting, mixed $value): ?int
    {
        $bounds = $this->bounds($setting);
        if (is_string($value)) {
            $value = trim($value);
            if ($value === ''
                || !ctype_digit($value)
                || strlen($value) > max(self::MAX_DIGITS, strlen((string) $bounds['max']))
            ) {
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
     * @param string $setting one of the setting constants of this class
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
     * @param string $setting one of the setting constants of this class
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
     * @param string $setting one of the setting constants of this class
     * @return int
     * @throws \InvalidArgumentException the setting is none of them
     */
    public function default(string $setting): int
    {
        return $this->bounds($setting)['default'];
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
            ?? throw new \InvalidArgumentException('The inbox has no whole-number setting of that name.');
    }
}
