<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake;

use Hryvinskyi\CookieConsent\Model\Runtime\StoreRestAddressInterface;

/**
 * A REST address that names the store and the route it was asked for
 */
class StoreRestAddressFake implements StoreRestAddressInterface
{
    public function forRoute(int $storeId, string $route): string
    {
        return 'https://shop.example/rest/store' . $storeId . '/' . $route;
    }
}
