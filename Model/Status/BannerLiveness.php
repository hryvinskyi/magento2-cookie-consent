<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status;

use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Store\StoreWebsitesInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Reads the banner's switch of each store view from the configuration, and its switch-on moment from the milestones
 *
 * The switch is read at the store view's scope, so a store view takes its own value, else its website's, else the
 * default scope's. A switch written past the configuration's save is read like any other; it only leaves no moment
 * behind.
 */
class BannerLiveness implements BannerLivenessInterface
{
    /**
     * @param ScopeConfigInterface $config
     * @param StoreWebsitesInterface $websites
     * @param SwitchOnMomentsInterface $moments
     */
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly StoreWebsitesInterface $websites,
        private readonly SwitchOnMomentsInterface $moments
    ) {
    }

    /**
     * @inheritDoc
     */
    public function isLive(?int $storeId): bool
    {
        return $this->liveStores($storeId) !== [];
    }

    /**
     * @inheritDoc
     */
    public function liveStoreViews(?int $storeId): int
    {
        return count($this->liveStores($storeId));
    }

    /**
     * @inheritDoc
     */
    public function switchedOnAt(?int $storeId): ?int
    {
        $moments = [];
        foreach ($this->liveStores($storeId) as $liveStoreId => $websiteId) {
            $moment = $this->moments->forStore($liveStoreId, $websiteId);
            if ($moment !== null) {
                $moments[] = $moment;
            }
        }

        return $moments === [] ? null : min($moments);
    }

    /**
     * The store views read where the banner is on, with their websites
     *
     * @param int|null $storeId
     * @return array<int, int> store view id → its website id
     * @throws \InvalidArgumentException
     */
    private function liveStores(?int $storeId): array
    {
        $stores = $storeId === null ? $this->everyStore() : [$storeId => $this->websites->websiteOf($storeId)];

        return array_filter(
            $stores,
            fn (int $id): bool => $this->config->isSetFlag(
                ConsentSettings::XML_PATH_ENABLED,
                SwitchOnMomentsInterface::SCOPE_STORES,
                $id
            ),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * Every storefront store view with its website
     *
     * @return array<int, int> store view id → its website id
     */
    private function everyStore(): array
    {
        $stores = [];
        foreach ($this->websites->storesByWebsite() as $websiteId => $storeIds) {
            foreach ($storeIds as $id) {
                $stores[$id] = $websiteId;
            }
        }

        return $stores;
    }
}
