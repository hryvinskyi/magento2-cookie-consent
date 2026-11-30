<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin;

use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;
use Hryvinskyi\CookieConsent\Model\Text\StoreLanguagesInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Reads the store views from the store manager, which holds them in memory, and their locales from the configuration
 *
 * A store view whose website cannot be read is listed under an empty website name rather than left out: the numbers
 * of a store view never go missing from the page because of its website's record.
 *
 * @phpstan-import-type StoreView from StoreViewsInterface
 */
class StoreViews implements StoreViewsInterface
{
    /**
     * @param StoreManagerInterface $storeManager
     * @param StorefrontStoresInterface $storefrontStores
     * @param StoreLanguagesInterface $languages
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly StorefrontStoresInterface $storefrontStores,
        private readonly StoreLanguagesInterface $languages
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws \Magento\Framework\Exception\NoSuchEntityException when a storefront store view vanished meanwhile
     */
    public function all(): array
    {
        $views = [];
        foreach ($this->storefrontStores->ids() as $storeId) {
            $store = $this->storeManager->getStore($storeId);
            $websiteId = (int) $store->getWebsiteId();
            $views[] = [
                'view' => [
                    'id' => $storeId,
                    'name' => (string) $store->getName(),
                    'website' => $this->websiteName($websiteId),
                    'locale' => $this->languages->localeOf($storeId),
                ],
                'websiteId' => $websiteId,
                'order' => $store instanceof Store ? (int) $store->getSortOrder() : 0,
            ];
        }
        usort(
            $views,
            static fn (array $left, array $right): int => [$left['websiteId'], $left['order'], $left['view']['id']]
                <=> [$right['websiteId'], $right['order'], $right['view']['id']]
        );

        return array_map(static fn (array $entry): array => $entry['view'], $views);
    }

    /**
     * @inheritDoc
     */
    public function defaultHome(): string
    {
        $store = $this->storeManager->getDefaultStoreView();
        if (!$store instanceof Store) {
            return '';
        }

        return rtrim((string) $store->getBaseUrl(UrlInterface::URL_TYPE_LINK), '/') . '/';
    }

    /**
     * The website's name; empty when it cannot be read
     *
     * @param int $websiteId
     * @return string
     */
    private function websiteName(int $websiteId): string
    {
        try {
            return (string) $this->storeManager->getWebsite($websiteId)->getName();
        } catch (LocalizedException) {
            return '';
        }
    }
}
