<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Gate;

/**
 * The path of a store's base address, under which every page of the store lies
 */
interface StoreBasePathInterface
{
    /**
     * The path of the store's base link address: `/`, or a sub-directory and the store code, such as `/shop/de/`
     *
     * @param int $storeId
     * @return string
     * @throws \LogicException the store cannot be resolved
     */
    public function forStore(int $storeId): string;
}
