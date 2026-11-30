<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Section;

use Hryvinskyi\AdminSetupWizard\Api\ConfigFieldPathInterface;
use Hryvinskyi\AdminSetupWizard\Api\ScopeTreeInterface;
use Hryvinskyi\CookieConsent\Model\Check\CheckRefusedException;
use Hryvinskyi\CookieConsent\Model\Check\StorefrontInterface;
use Hryvinskyi\CookieConsent\Model\Config\TestModeSettings;
use Hryvinskyi\CookieConsent\Model\Config\TestModeSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Request\TestModeRequestInterface;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;
use Hryvinskyi\CookieConsent\Model\Wizard\DataSectionInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * What the wizard's Check step needs besides the check's own endpoints: `{"testMode": bool, "testModeAnchor": …,
 * "stores": [{"scope": "store:1", "address": …}], "resolve": [{"scope": "website:1", "store": "store:1"}]}`
 *
 * - `testMode`: whether test mode is on; the check runs only in test mode.
 * - `testModeAnchor`: the fragment that opens the group holding Test Mode on the configuration page, which the
 *   page's own script reads as "expand this group". Test Mode is a default-scope setting the configuration page
 *   shows nowhere else, so the step links to the configuration page at the default scope with this fragment.
 * - `stores`: each storefront store view's test address, its secure base with `?consent_test=1`, and the store
 *   parameter when the store view shares its website's address. Opened in the admin's own browser it shows that store
 *   view's banner in test mode, but no check runs there: that needs the run's token.
 * - `resolve`: the store view each scope above the store views stands for: the default store view of the default
 *   website for the default scope, and each website's default store view. A scope without one is absent.
 */
class CheckSection implements DataSectionInterface
{
    public const KEY = 'check';

    /** What the configuration page's script reads after a group's id in the fragment as "expand this group" */
    private const GROUP_ANCHOR_SUFFIX = '-link';

    /**
     * @param TestModeSettingsInterface $testMode
     * @param StorefrontStoresInterface $storefrontStores
     * @param StorefrontInterface $storefront
     * @param StoreManagerInterface $storeManager
     * @param ConfigFieldPathInterface $fieldPath
     */
    public function __construct(
        private readonly TestModeSettingsInterface $testMode,
        private readonly StorefrontStoresInterface $storefrontStores,
        private readonly StorefrontInterface $storefront,
        private readonly StoreManagerInterface $storeManager,
        private readonly ConfigFieldPathInterface $fieldPath
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getKey(): string
    {
        return self::KEY;
    }

    /**
     * @inheritDoc
     *
     * @return array{
     *     testMode: bool,
     *     testModeAnchor: string,
     *     stores: list<array{scope: string, address: string}>,
     *     resolve: list<array{scope: string, store: string}>
     * }
     */
    public function getData(): array
    {
        return [
            'testMode' => $this->testMode->isOn(),
            'testModeAnchor' => $this->testModeAnchor(),
            'stores' => $this->stores(),
            'resolve' => $this->resolve(),
        ];
    }

    /**
     * The configuration page's fragment that expands the group Test Mode sits in
     *
     * The page gives a group the id of its path with underscores for slashes (`section_group`), and expands the group
     * whose id the fragment names, followed by `-link`.
     *
     * @return string
     * @throws \InvalidArgumentException When the configuration page has no Test Mode field
     */
    private function testModeAnchor(): string
    {
        $path = explode('/', $this->fieldPath->locate(TestModeSettings::XML_PATH_TEST_MODE));
        array_pop($path);

        return implode('_', $path) . self::GROUP_ANCHOR_SUFFIX;
    }

    /**
     * Each storefront store view's test address
     *
     * @return list<array{scope: string, address: string}>
     */
    private function stores(): array
    {
        $stores = [];
        foreach ($this->storefrontStores->ids() as $storeId) {
            try {
                $address = $this->storefront->secureBase($storeId);
            } catch (CheckRefusedException) {
                continue;
            }
            $stores[] = [
                'scope' => ScopeTreeInterface::STORE_PREFIX . $storeId,
                'address' => $this->storefront->reach(
                    $storeId,
                    $address . '?' . TestModeRequestInterface::PARAM . '=' . TestModeRequestInterface::ENTER
                ),
            ];
        }

        return $stores;
    }

    /**
     * The store view the default scope and each website stand for
     *
     * @return list<array{scope: string, store: string}>
     */
    private function resolve(): array
    {
        $resolve = [];
        $default = (int) $this->storeManager->getDefaultStoreView()?->getId();
        if ($this->storefrontStores->has($default)) {
            $resolve[] = [
                'scope' => ScopeTreeInterface::DEFAULT_SCOPE,
                'store' => ScopeTreeInterface::STORE_PREFIX . $default,
            ];
        }
        foreach ($this->storeManager->getWebsites() as $website) {
            try {
                $group = $this->storeManager->getGroup((string) $website->getDefaultGroupId());
                $storeId = (int) $group->getDefaultStoreId();
            } catch (LocalizedException) {
                continue;
            }
            if ($this->storefrontStores->has($storeId)) {
                $resolve[] = [
                    'scope' => ScopeTreeInterface::WEBSITE_PREFIX . (int) $website->getId(),
                    'store' => ScopeTreeInterface::STORE_PREFIX . $storeId,
                ];
            }
        }

        return $resolve;
    }
}
