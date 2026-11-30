<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Store;

/**
 * Makes an address of a store view's storefront reach that store view
 *
 * A request to a store view's base address is served by the store view the platform picks for it: the one its path
 * names when store codes are part of addresses, otherwise the one the platform's store parameter names, else the
 * one a store cookie names, else the website's default store view. A store view that shares its website's address
 * and is not that website's default is therefore reached only when the address names it with the store parameter;
 * that parameter is what this adds. An address whose path names the store view already, or that leads to the
 * website's default store view, is left as it is.
 */
interface StoreViewAddressInterface
{
    /** The platform's request parameter that names the store view to serve */
    public const STORE_PARAM = '___store';

    /**
     * The address, with the store parameter when the store view needs it to be reached
     *
     * The parameter goes into the query, before any fragment. The address of a store view that does not exist is
     * left as it is.
     *
     * @param int $storeId
     * @param string $address an address under the store view's base address, or a path of it
     * @return string
     */
    public function reach(int $storeId, string $address): string;
}
