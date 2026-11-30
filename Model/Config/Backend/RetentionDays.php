<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Backend;

use Hryvinskyi\CookieConsent\Model\Config\RecordRetentionInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\ValidatorException;

/**
 * Refuses to save a record retention that is not a whole number of days from 400 to 3 650, and stores it without
 * surrounding whitespace
 *
 * The floor is the longest a consent can live, so the message says why: a record is the proof of a consent and
 * has to be kept at least as long. The settings reader reads anything this refuses as the default, so a value that
 * reaches the configuration another way cannot shorten the retention either.
 */
class RetentionDays extends Value
{
    /** More digits than the largest bound has; a longer string is out of range without being read */
    private const MAX_DIGITS = 4;

    /**
     * Refuse a value out of range
     *
     * @return $this
     * @throws ValidatorException
     */
    public function beforeSave()
    {
        $days = $this->days($this->getValue());
        if ($days === null) {
            throw new ValidatorException(
                __(
                    'The record retention must be a whole number of days from %1 to %2. A consent lasts up to %1 '
                    . 'days, and its record is the proof of it, so a record is kept at least that long.',
                    RecordRetentionInterface::MIN_RETENTION_DAYS,
                    RecordRetentionInterface::MAX_RETENTION_DAYS
                )
            );
        }
        $this->setValue((string) $days);

        return parent::beforeSave();
    }

    /**
     * The days a submitted value says; null when it is not a whole number within the bounds
     *
     * Accepts an integer, or a string of decimal digits with surrounding whitespace.
     *
     * @param mixed $value
     * @return int|null
     */
    private function days(mixed $value): ?int
    {
        if (is_string($value)) {
            $value = trim($value);
            if ($value === '' || !ctype_digit($value) || strlen($value) > self::MAX_DIGITS) {
                return null;
            }
            $value = (int) $value;
        }
        if (!is_int($value)
            || $value < RecordRetentionInterface::MIN_RETENTION_DAYS
            || $value > RecordRetentionInterface::MAX_RETENTION_DAYS
        ) {
            return null;
        }

        return $value;
    }
}
