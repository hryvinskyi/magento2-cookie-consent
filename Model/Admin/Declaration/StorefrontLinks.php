<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\Model\Banner\PrivacyPageInterface;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Where *View on the storefront* leads for each scope of the Declaration page's texts
 *
 * A store view's own cookie policy page when its settings name one that shows there, else its home page. The default
 * texts lead where the default store view does. A scope whose store cannot be read leads nowhere and is left out.
 *
 * @phpstan-type Link array{store: int, url: string}
 */
class StorefrontLinks
{
    private const DEFAULT_STORE_ID = 0;

    /**
     * @param StoreManagerInterface $storeManager
     * @param StorefrontStoresInterface $storefrontStores
     * @param PrivacyPageInterface $privacyPage
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly StorefrontStoresInterface $storefrontStores,
        private readonly PrivacyPageInterface $privacyPage
    ) {
    }

    /**
     * The address of each scope: the default texts (store 0) first, then the store views by id
     *
     * @return list<Link>
     */
    public function all(): array
    {
        $links = [];
        $default = $this->storeManager->getDefaultStoreView();
        if ($default instanceof Store) {
            $links[] = ['store' => self::DEFAULT_STORE_ID, 'url' => $this->address($default)];
        }
        foreach ($this->storefrontStores->ids() as $storeId) {
            $store = $this->storeManager->getStore($storeId);
            if ($store instanceof Store) {
                $links[] = ['store' => $storeId, 'url' => $this->address($store)];
            }
        }

        return array_values(array_filter($links, static fn (array $link): bool => $link['url'] !== ''));
    }

    /**
     * The store view's cookie policy page, else its home page
     *
     * @param Store $store
     * @return string
     */
    private function address(Store $store): string
    {
        $policy = $this->privacyPage->url((int) $store->getId());

        return $policy !== '' ? $policy : rtrim((string) $store->getBaseUrl(UrlInterface::URL_TYPE_LINK), '/') . '/';
    }
}
