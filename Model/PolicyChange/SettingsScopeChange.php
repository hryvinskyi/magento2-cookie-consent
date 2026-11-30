<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\PolicyChange;

use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Announces a change of the module's settings for the stores of the scope they were saved in
 *
 * A store view scope reaches that store, a website scope the stores of that website, the default scope every store.
 * The scope is named the way the settings form names it, by id or by code; a scope that no longer exists announces
 * every store, so that nothing stays cached by mistake.
 */
class SettingsScopeChange
{
    /**
     * @param StoreManagerInterface $storeManager
     * @param PolicyChangeInterface $policyChange
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly PolicyChangeInterface $policyChange
    ) {
    }

    /**
     * Announce the stores of the scope
     *
     * @param string $website the website's id or code; empty unless the website scope was saved
     * @param string $store the store view's id or code; empty unless the store view scope was saved
     * @return void
     */
    public function announce(string $website, string $store): void
    {
        try {
            $storeIds = $this->storeIds($website, $store);
        } catch (LocalizedException) {
            $storeIds = null;
        }

        if ($storeIds === null) {
            $this->policyChange->announce();

            return;
        }
        if ($storeIds !== []) {
            $this->policyChange->announce($storeIds);
        }
    }

    /**
     * The ids of the scope's stores; null for the default scope, which means every store
     *
     * A website without stores has an empty list, and nothing is announced for it.
     *
     * @param string $website
     * @param string $store
     * @return list<int>|null
     * @throws LocalizedException the scope does not exist
     */
    private function storeIds(string $website, string $store): ?array
    {
        if ($store !== '') {
            return [(int) $this->storeManager->getStore($store)->getId()];
        }
        if ($website === '') {
            return null;
        }

        $websiteId = (int) $this->storeManager->getWebsite($website)->getId();
        $storeIds = [];
        foreach ($this->storeManager->getStores() as $candidate) {
            if ((int) $candidate->getWebsiteId() === $websiteId) {
                $storeIds[] = (int) $candidate->getId();
            }
        }

        return $storeIds;
    }
}
