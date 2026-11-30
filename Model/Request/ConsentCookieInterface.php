<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Request;

/**
 * The consent cookie this request carries
 */
interface ConsentCookieInterface
{
    /**
     * The raw cookie value; null when the request carries none
     *
     * @return string|null
     */
    public function value(): ?string;
}
