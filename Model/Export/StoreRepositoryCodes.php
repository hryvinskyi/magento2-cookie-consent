<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Api\StoreRepositoryInterface;

/**
 * Reads a store view's code from the store repository, which keeps the store views it has loaded
 *
 * A record outlives the store view it was given on, so a store view that is gone is written as its id.
 */
class StoreRepositoryCodes implements StoreCodesInterface
{
    /**
     * @param StoreRepositoryInterface $stores
     */
    public function __construct(private readonly StoreRepositoryInterface $stores)
    {
    }

    /**
     * @inheritDoc
     */
    public function code(int $storeId): string
    {
        try {
            return (string) $this->stores->getById($storeId)->getCode();
        } catch (NoSuchEntityException) {
            return (string) $storeId;
        }
    }
}
