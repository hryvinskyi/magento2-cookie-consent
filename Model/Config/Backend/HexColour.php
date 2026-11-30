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
 * Refuses an accent colour that is not `#` and six hexadecimal digits, and stores it in lower case
 *
 * Surrounding whitespace is dropped first. The colour reaches the storefront as a style value, so nothing else may
 * pass: no shorthand, no name, no function.
 */
class HexColour extends Value
{
    private const COLOUR = '/\A#[0-9a-fA-F]{6}\z/';

    /**
     * Refuse anything but a six-digit hexadecimal colour
     *
     * @return $this
     * @throws ValidatorException
     */
    public function beforeSave()
    {
        $value = $this->getData('value');
        $colour = is_string($value) ? trim($value) : '';
        if (preg_match(self::COLOUR, $colour) !== 1) {
            throw new ValidatorException(__('Use a six-digit colour such as #8c4a2b.'));
        }
        $this->setValue(strtolower($colour));

        return parent::beforeSave();
    }
}
