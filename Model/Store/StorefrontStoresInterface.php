<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Store;

/**
 * The stores that have a storefront: every store but the admin store
 */
interface StorefrontStoresInterface
{
    /**
     * The ids of every storefront store, in ascending order
     *
     * @return list<int>
     */
    public function ids(): array;

    /**
     * Whether a storefront store has this id
     *
     * @param int $storeId
     * @return bool
     */
    public function has(int $storeId): bool;

    /**
     * The id of the store view the default website's storefront opens on; null when there is none
     *
     * @return int|null
     */
    public function defaultId(): ?int;
}
