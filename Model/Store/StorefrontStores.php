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
 * The storefront stores as the platform's store manager lists them, inactive ones included
 */
class StorefrontStores implements StorefrontStoresInterface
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
    public function ids(): array
    {
        $ids = [];
        foreach ($this->storeManager->getStores(false) as $store) {
            $ids[] = (int) $store->getId();
        }
        sort($ids);

        return array_values(array_unique($ids));
    }

    /**
     * @inheritDoc
     */
    public function has(int $storeId): bool
    {
        return in_array($storeId, $this->ids(), true);
    }

    /**
     * @inheritDoc
     */
    public function defaultId(): ?int
    {
        $store = $this->storeManager->getDefaultStoreView();

        return $store === null ? null : (int) $store->getId();
    }
}
