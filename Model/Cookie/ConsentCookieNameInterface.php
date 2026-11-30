<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Cookie;

/**
 * The name of the consent cookie this request reads and writes
 *
 * Whatever reads, writes or prints the consent cookie's name asks here, so a test request uses its own cookie
 * everywhere at once.
 */
interface ConsentCookieNameInterface
{
    /**
     * The configured name; in a test request, its test variant
     *
     * @return string
     */
    public function name(): string;
}
