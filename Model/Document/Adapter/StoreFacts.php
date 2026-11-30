<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Document\Adapter;

use Hryvinskyi\CookieConsent\Model\Document\StoreFactsInterface;
use Hryvinskyi\CookieConsent\Model\Locale\ScopeLocales;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\Information;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The store view's names and locale from the platform's stores and configuration
 *
 * The store's name is the one set in the store information for the store view, else the name of the store the view
 * belongs to.
 */
class StoreFacts implements StoreFactsInterface
{
    /**
     * @param StoreManagerInterface $storeManager
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * @inheritDoc
     */
    public function storeName(int $storeId): ?string
    {
        $store = $this->store($storeId);
        if ($store === null) {
            return null;
        }
        $configured = $this->value(Information::XML_PATH_STORE_INFO_NAME, $storeId);
        if ($configured !== null) {
            return $configured;
        }
        $group = $this->storeManager->getGroup((string) $store->getStoreGroupId());

        return $this->named((string) $group->getName());
    }

    /**
     * @inheritDoc
     */
    public function viewName(int $storeId): ?string
    {
        $store = $this->store($storeId);

        return $store === null ? null : $this->named((string) $store->getName());
    }

    /**
     * The name, or null when it is empty
     *
     * @param string $name
     * @return string|null
     */
    private function named(string $name): ?string
    {
        return trim($name) === '' ? null : $name;
    }

    /**
     * @inheritDoc
     */
    public function viewLocale(int $storeId): ?string
    {
        return $this->store($storeId) === null ? null : $this->value(ScopeLocales::XML_PATH_LOCALE, $storeId);
    }

    /**
     * The store view, or null when there is none of that id
     *
     * @param int $storeId
     * @return StoreInterface|null
     */
    private function store(int $storeId): ?StoreInterface
    {
        try {
            return $this->storeManager->getStore($storeId);
        } catch (NoSuchEntityException) {
            return null;
        }
    }

    /**
     * A text the store view's configuration holds, inheritance included; null when it is empty
     *
     * @param string $path
     * @param int $storeId
     * @return string|null
     */
    private function value(string $path, int $storeId): ?string
    {
        $value = $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORES, $storeId);
        $text = is_string($value) ? trim($value) : '';

        return $text === '' ? null : $text;
    }
}
