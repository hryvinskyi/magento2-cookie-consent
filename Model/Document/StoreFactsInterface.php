<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Document;

/**
 * What a record's sheet says about the store view a record was made on
 *
 * A record outlives its store view: for a store view deleted since, every answer is null.
 */
interface StoreFactsInterface
{
    /**
     * The name the store goes by on the store view's storefront
     *
     * @param int $storeId
     * @return string|null
     */
    public function storeName(int $storeId): ?string;

    /**
     * The store view's own name
     *
     * @param int $storeId
     * @return string|null
     */
    public function viewName(int $storeId): ?string;

    /**
     * The store view's locale code, such as `de_DE`
     *
     * @param int $storeId
     * @return string|null
     */
    public function viewLocale(int $storeId): ?string;
}
