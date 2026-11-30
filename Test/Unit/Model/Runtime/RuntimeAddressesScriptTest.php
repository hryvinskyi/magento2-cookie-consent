<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime;

use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAddresses;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StoreViewAddressFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\ViewContextFake;
use Hryvinskyi\ThemeAssets\Api\AssetPathResolverInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * The runtime script's address carries the static-content version and the fingerprint, and, built for a test
 * request, the test parameter as a last path segment, so a cache keyed by the address keeps a tester's answer apart;
 * the script and the declaration fragment of a store view that shares its website's address name it with the store
 * parameter, so they are answered for that store view
 */
class RuntimeAddressesScriptTest extends TestCase
{
    private const BASE = 'https://shop.example/en/';
    private const ADDRESS = self::BASE . 'cookie-consent/runtime/script/v/1794528000/h/0123456789abcdef';

    public function testAnOrdinaryRequestGetsTheAddressWithoutTheTestParameter(): void
    {
        self::assertSame(self::ADDRESS, $this->addresses(new ConsentActivityFake())->script(1, '0123456789abcdef'));
    }

    public function testATestRequestGetsTheAddressWithTheTestParameter(): void
    {
        $address = $this->addresses(new ConsentActivityFake(testMode: true, testRequest: true))
            ->script(1, '0123456789abcdef');

        self::assertSame(self::ADDRESS . '/consent_test/1', $address);
    }

    public function testAStoreViewSharingItsWebsitesAddressIsNamedInTheScriptAndDeclarationAddresses(): void
    {
        $addresses = $this->addresses(
            new ConsentActivityFake(testMode: true, testRequest: true),
            new StoreViewAddressFake([1 => 'second'])
        );

        self::assertSame(
            self::ADDRESS . '/consent_test/1?___store=second',
            $addresses->script(1, '0123456789abcdef')
        );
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

    private function addresses(
        ConsentActivityFake $activity,
        StoreViewAddressFake $storeViews = new StoreViewAddressFake()
    ): RuntimeAddresses {
        $store = $this->createStub(Store::class);
        $store->method('getBaseUrl')->willReturnMap([[UrlInterface::URL_TYPE_LINK, null, self::BASE]]);
        $store->method('getCode')->willReturn('second');
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($store);

        return new RuntimeAddresses(
            $stores,
            $this->createStub(AssetPathResolverInterface::class),
            new ViewContextFake(),
            $activity,
            $storeViews
        );
    }
}
