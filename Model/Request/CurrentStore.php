<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Request;

use Magento\Store\Model\StoreManagerInterface;

/**
 * The current store as the platform's store manager resolves it
 */
class CurrentStore implements CurrentStoreInterface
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
    public function id(): int
    {
        return (int) $this->storeManager->getStore()->getId();
    }
}
