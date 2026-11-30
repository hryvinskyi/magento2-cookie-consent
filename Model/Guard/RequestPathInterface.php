<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Guard;

/**
 * The path of the request a cookie is written in, as the guard reports it with an undeclared name
 */
interface RequestPathInterface
{
    /**
     * The request's path without its query; empty when the request has none
     *
     * @return string
     */
    public function current(): string;
}
