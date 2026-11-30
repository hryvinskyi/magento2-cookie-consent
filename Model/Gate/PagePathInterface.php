<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Gate;

/**
 * The path of the address the current page was asked for, as the browser shows it for that page
 */
interface PagePathInterface
{
    /**
     * The raw path of the request's address, without its query
     *
     * Sub-directory and store code included, nothing decoded; empty when the request has no address.
     *
     * @return string
     */
    public function current(): string;
}
