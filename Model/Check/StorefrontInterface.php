<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * What a storefront check needs to know of a store view: whether it exists, its code, its base addresses and how an
 * address reaches it
 */
interface StorefrontInterface
{
    /**
     * Whether a store view exists under the id; the admin store does not count
     *
     * @param int $storeId
     * @return bool
     */
    public function exists(int $storeId): bool;

    /**
     * The store view's code; empty when it no longer exists
     *
     * @param int $storeId
     * @return string
     */
    public function code(int $storeId): string;

    /**
     * The store view's secure base link address, ending in a slash
     *
     * @param int $storeId
     * @return string
     * @throws CheckRefusedException the store view does not exist
     */
    public function secureBase(int $storeId): string;

    /**
     * The store view's base link address as a page of the current request links to it, ending in a slash
     *
     * @param int $storeId
     * @return string
     * @throws CheckRefusedException the store view does not exist
     */
    public function linkBase(int $storeId): string;

    /**
     * An address of the store view's storefront, made to reach this store view and no other
     *
     * A store view that shares its website's address is served only when the address names it; see
     * {@see \Hryvinskyi\CookieConsent\Model\Store\StoreViewAddressInterface}.
     *
     * @param int $storeId
     * @param string $address an address under one of the store view's base addresses, or a path of it
     * @return string
     */
    public function reach(int $storeId, string $address): string;
}
