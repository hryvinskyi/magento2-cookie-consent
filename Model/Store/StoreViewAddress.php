<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Store;

use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Reads through the platform's store manager whether a store view's addresses name it, and names it with the store
 * parameter when they do not
 */
class StoreViewAddress implements StoreViewAddressInterface
{
    private const ADMIN_STORE_ID = 0;

    /**
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(private readonly StoreManagerInterface $storeManager)
    {
    }

    /**
     * @inheritDoc
     */
    public function reach(int $storeId, string $address): string
    {
        $code = $this->codeToName($storeId);
        if ($code === null) {
            return $address;
        }
        $hash = strpos($address, '#');
        $head = $hash === false ? $address : substr($address, 0, $hash);
        $fragment = $hash === false ? '' : substr($address, $hash);

        return $head . (str_contains($head, '?') ? '&' : '?')
            . http_build_query([self::STORE_PARAM => $code], '', '&', PHP_QUERY_RFC3986)
            . $fragment;
    }

    /**
     * The store view's code when its addresses do not name it; null when they do or it does not exist
     *
     * @param int $storeId
     * @return string|null
     */
    private function codeToName(int $storeId): ?string
    {
        if ($storeId <= self::ADMIN_STORE_ID) {
            return null;
        }
        try {
            $store = $this->storeManager->getStore($storeId);
            if (!$store instanceof Store || $store->isUseStoreInUrl()) {
                return null;
            }
            $website = $this->storeManager->getWebsite((int) $store->getWebsiteId());
            $default = (int) $this->storeManager->getGroup((string) $website->getDefaultGroupId())->getDefaultStoreId();
        } catch (LocalizedException) {
            return null;
        }
        $code = (string) $store->getCode();

        return $default === $storeId || $code === '' ? null : $code;
    }
}
