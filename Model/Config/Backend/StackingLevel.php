<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Backend;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\ValidatorException;

/**
 * Refuses a stacking level that is not a whole number from 0 to 2 147 483 647, and stores it without leading zeros
 *
 * The level becomes the z-index of every layer the banner draws; the upper bound is the largest a browser accepts.
 * Surrounding whitespace is dropped first; a sign, a point or anything but digits is refused.
 */
class StackingLevel extends Value
{
    public const MAX_LEVEL = 2147483647;

    /** As many digits as the largest level has; a longer string is out of range without being read */
    private const MAX_DIGITS = 10;

    /**
     * Refuse anything but a whole number in range
     *
     * @return $this
     * @throws ValidatorException
     */
    public function beforeSave()
    {
        $value = $this->getData('value');
        $level = is_string($value) || is_int($value) ? trim((string) $value) : '';
        if ($level === ''
            || !ctype_digit($level)
            || strlen(ltrim($level, '0')) > self::MAX_DIGITS
            || (int) $level > self::MAX_LEVEL
        ) {
            throw new ValidatorException(__('Enter a whole number.'));
        }
        $this->setValue((string) (int) $level);

        return parent::beforeSave();
    }
}
