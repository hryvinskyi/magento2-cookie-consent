<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Html;

/**
 * Reads the text an attribute value stands for, and writes text as an attribute value
 */
interface AttributeTextInterface
{
    /**
     * The text a raw attribute value stands for: its character references decoded, as a browser decodes them
     *
     * @param string $raw
     * @return string
     */
    public function decode(string $raw): string;

    /**
     * Text escaped for a value written between double quotes
     *
     * @param string $text
     * @return string
     */
    public function escape(string $text): string;
}
