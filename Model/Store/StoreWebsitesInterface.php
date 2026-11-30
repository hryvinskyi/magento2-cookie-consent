<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Store;

/**
 * Which website each storefront store view belongs to
 */
interface StoreWebsitesInterface
{
    /**
     * Every website that has a storefront store view, with its store views
     *
     * @return array<int, list<int>> website id → its storefront store view ids, both ascending
     */
    public function storesByWebsite(): array;

    /**
     * The website of a storefront store view
     *
     * @param int $storeId
     * @return int
     * @throws \InvalidArgumentException when no storefront store view has the id
     */
    public function websiteOf(int $storeId): int;
}
