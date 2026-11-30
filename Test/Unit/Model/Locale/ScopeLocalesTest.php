<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Locale;

use Hryvinskyi\CookieConsent\Model\Locale\ScopeLocales;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Locale\Fake\ScopedConfigFake;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Api\Data\WebsiteInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Every scope the store manager knows gets the locale the configuration gives it, read once per scope, and an empty
 * value falls back to the default scope's
 */
class ScopeLocalesTest extends TestCase
{
    public function testEveryScopeIsReadOnceAndNamedTheWayTheWizardNamesIt(): void
    {
        $config = new ScopedConfigFake([
            'default:' => 'en_US',
            'websites:1' => 'en_US',
            'websites:2' => 'de_DE',
            'stores:1' => 'en_GB',
            'stores:2' => 'de_DE',
            'stores:3' => 'de_AT',
        ]);

        $locales = (new ScopeLocales($config, $this->stores([2, 1], [3, 1, 2])))->locales();

        self::assertSame(
            [
                'default' => 'en_US',
                'website:1' => 'en_US',
                'website:2' => 'de_DE',
                'store:1' => 'en_GB',
                'store:2' => 'de_DE',
                'store:3' => 'de_AT',
            ],
            $locales
        );
        self::assertSame(
            [
                ['general/locale/code', 'default', null],
                ['general/locale/code', 'websites', 1],
                ['general/locale/code', 'websites', 2],
                ['general/locale/code', 'stores', 1],
                ['general/locale/code', 'stores', 2],
                ['general/locale/code', 'stores', 3],
            ],
            $config->reads
        );
    }

    public function testAnEmptyOrUnreadableLocaleFallsBackToTheDefaultScopes(): void
    {
        $config = new ScopedConfigFake(['default:' => ' fr_FR ', 'websites:1' => '', 'stores:1' => ['de_DE']]);

        self::assertSame(
            ['default' => 'fr_FR', 'website:1' => 'fr_FR', 'store:1' => 'fr_FR'],
            (new ScopeLocales($config, $this->stores([1], [1])))->locales()
        );
    }

    public function testWithoutAnyStoredLocaleThePlatformsDefaultIsUsed(): void
    {
        self::assertSame(
            ['default' => 'en_US'],
            (new ScopeLocales(new ScopedConfigFake([]), $this->stores([], [])))->locales()
        );
    }

    /**
     * A store manager that knows these websites and store views, the admin ones left out as it leaves them out
     *
     * @param list<int> $websiteIds
     * @param list<int> $storeIds
     */
    private function stores(array $websiteIds, array $storeIds): StoreManagerInterface
    {
        $websites = [];
        foreach ($websiteIds as $id) {
            $website = $this->createStub(WebsiteInterface::class);
            $website->method('getId')->willReturn($id);
            $websites[$id] = $website;
        }
        $stores = [];
        foreach ($storeIds as $id) {
            $store = $this->createStub(StoreInterface::class);
            $store->method('getId')->willReturn($id);
            $stores[$id] = $store;
        }
        $manager = $this->createStub(StoreManagerInterface::class);
        $manager->method('getWebsites')->willReturn($websites);
        $manager->method('getStores')->willReturn($stores);

        return $manager;
    }
}
