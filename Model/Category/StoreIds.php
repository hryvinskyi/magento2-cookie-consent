<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

use Magento\Store\Model\StoreManagerInterface;

/**
 * The stores the store manager knows
 */
class StoreIds implements StoreIdsInterface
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
    public function all(): array
    {
        $ids = [];
        foreach ($this->storeManager->getStores(true) as $store) {
            $ids[] = (int) $store->getId();
        }

        return $ids;
    }
}
