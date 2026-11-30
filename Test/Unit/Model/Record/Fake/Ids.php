<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake;

/**
 * Lower-case UUID v4 consent ids that differ only in their last digits, one per number
 */
class Ids
{
    /**
     * The consent id of a number
     *
     * @param int $number 0 to 999 999 999 999
     * @return string
     */
    public static function of(int $number): string
    {
        return sprintf('3f2b8a5e-9c1d-4e7a-b1f0-%012d', $number);
    }
}
