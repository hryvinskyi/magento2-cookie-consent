<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * The cache tag of everything that prints or caches a store's policy or cookie declaration
 *
 * The module's cached read models carry it, and every storefront block that prints either returns it from
 * `getIdentities()`: one clean by this tag then reaches the cached pages as well as the cached read models.
 *
 * @api
 */
interface PolicyCacheTagInterface
{
    /**
     * The tag of a store
     *
     * @param int $storeId
     * @return string
     */
    public function forStore(int $storeId): string;
}
