<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Store;

use Magento\Store\Model\StoreManagerInterface;

/**
 * Reads the store views and their websites from the store manager; the admin store is no storefront
 */
class StoreWebsites implements StoreWebsitesInterface
{
    /**
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(private readonly StoreManagerInterface $storeManager)
    {
    }

    /**
     * @inheritDoc
     */
    public function storesByWebsite(): array
    {
        $byWebsite = [];
        foreach ($this->storeManager->getStores(false) as $store) {
            $byWebsite[(int) $store->getWebsiteId()][] = (int) $store->getId();
        }
        ksort($byWebsite, SORT_NUMERIC);
        foreach ($byWebsite as $websiteId => $storeIds) {
            sort($storeIds, SORT_NUMERIC);
            $byWebsite[$websiteId] = array_values(array_unique($storeIds));
        }

        return $byWebsite;
    }

    /**
     * @inheritDoc
     */
    public function websiteOf(int $storeId): int
    {
        foreach ($this->storesByWebsite() as $websiteId => $storeIds) {
            if (in_array($storeId, $storeIds, true)) {
                return $websiteId;
            }
        }

        throw new \InvalidArgumentException(sprintf('Store view %d has no storefront.', $storeId));
    }
}
