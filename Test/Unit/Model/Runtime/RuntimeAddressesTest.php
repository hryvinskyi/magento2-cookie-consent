<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime;

use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAddresses;
use Hryvinskyi\CookieConsent\Model\Runtime\StoreRestAddress;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StoreViewAddressFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\ViewContextFake;
use Hryvinskyi\ThemeAssets\Api\AssetPathResolverInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * The declaration fragment's address of a store view that shares its website's address names it with the store
 * parameter, so it is answered for that store view; a REST endpoint's address names the store view by its code
 */
class RuntimeAddressesTest extends TestCase
{
    private const BASE = 'https://shop.example/en/';

    public function testAStoreViewSharingItsWebsitesAddressIsNamedInTheDeclarationAndRestAddresses(): void
    {
        $addresses = $this->addresses(new StoreViewAddressFake([1 => 'second']));

        self::assertSame(
            self::BASE . 'cookie-consent/ui/declaration?___store=second',
            $addresses->endpoints(1)['declaration']
        );
        self::assertSame(
            self::BASE . 'rest/second/V1/cookie-consent/decisions',
            $addresses->endpoints(1)['decisions'],
            'a REST address names the store view by its code already'
        );
    }

    private function addresses(StoreViewAddressFake $storeViews = new StoreViewAddressFake()): RuntimeAddresses
    {
        $store = $this->createStub(Store::class);
        $store->method('getBaseUrl')->willReturnMap([[UrlInterface::URL_TYPE_LINK, null, self::BASE]]);
        $store->method('getCode')->willReturn('second');
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($store);

        return new RuntimeAddresses(
            $stores,
            new StoreRestAddress($stores),
            $this->createStub(AssetPathResolverInterface::class),
            new ViewContextFake(),
            $storeViews
        );
    }
}
