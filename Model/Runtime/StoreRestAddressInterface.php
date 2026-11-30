<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

/**
 * The absolute address of one of the module's REST routes for a store
 */
interface StoreRestAddressInterface
{
    /**
     * The route's address under the store's REST prefix, which carries the store code
     *
     * @param int $storeId
     * @param string $route the route as the web API declares it, without its leading slash: `V1/…`
     * @return string
     * @throws \LogicException the store cannot be resolved
     */
    public function forRoute(int $storeId, string $route): string;
}
