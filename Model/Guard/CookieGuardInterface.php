<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Guard;

/**
 * The server's cookie guard: whether a cookie the storefront is about to write may be written
 *
 * Asked on every public cookie write of a storefront, REST or GraphQL request, so a warm cache answers without a
 * query. A page the built-in page cache answers writes no public cookie, so it never asks. It never throws: a guard
 * that cannot decide lets the write through.
 */
interface CookieGuardInterface
{
    /**
     * Whether the cookie of this name may be written for the current visitor on the current store
     *
     * @param string $name
     * @return bool
     */
    public function allows(string $name): bool;
}
