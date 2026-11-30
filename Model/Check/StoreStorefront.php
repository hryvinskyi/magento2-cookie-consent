<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

use Hryvinskyi\CookieConsent\Model\Store\StoreViewAddressInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Reads store views through the platform's store manager
 */
class StoreStorefront implements StorefrontInterface
{
    private const ADMIN_STORE_ID = 0;

    /**
     * @param StoreManagerInterface $storeManager
     * @param StoreViewAddressInterface $addresses
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly StoreViewAddressInterface $addresses
    ) {
    }

    /**
     * @inheritDoc
     */
    public function exists(int $storeId): bool
    {
        return $this->find($storeId) !== null;
    }

    /**
     * @inheritDoc
     */
    public function code(int $storeId): string
    {
        return (string) $this->find($storeId)?->getCode();
    }

    /**
     * @inheritDoc
     */
    public function secureBase(int $storeId): string
    {
        return $this->base($storeId, true);
    }

    /**
     * @inheritDoc
     */
    public function linkBase(int $storeId): string
    {
        return $this->base($storeId, null);
    }

    /**
     * @inheritDoc
     */
    public function reach(int $storeId, string $address): string
    {
        return $this->addresses->reach($storeId, $address);
    }

    /**
     * The base link address, ending in a slash
     *
     * @param int $storeId
     * @param bool|null $secure true for the secure address; null for the current request's
     * @return string
     * @throws CheckRefusedException
     */
    private function base(int $storeId, ?bool $secure): string
    {
        $store = $this->find($storeId);
        if (!$store instanceof Store) {
            throw new CheckRefusedException(CheckRefusedException::UNKNOWN_STORE);
        }

        return rtrim((string) $store->getBaseUrl(UrlInterface::URL_TYPE_LINK, $secure), '/') . '/';
    }

    /**
     * The store view; null when none exists under the id, or the id is the admin store's
     *
     * @param int $storeId
     * @return StoreInterface|null
     */
    private function find(int $storeId): ?StoreInterface
    {
        if ($storeId <= self::ADMIN_STORE_ID) {
            return null;
        }
        try {
            return $this->storeManager->getStore($storeId);
        } catch (NoSuchEntityException) {
            return null;
        }
    }
}
