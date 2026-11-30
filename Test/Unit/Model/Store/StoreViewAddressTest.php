<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Store;

use Hryvinskyi\CookieConsent\Model\Store\StoreViewAddress;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Api\Data\GroupInterface;
use Magento\Store\Api\Data\WebsiteInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * A store view is named with the store parameter exactly when its addresses do not name it: it shares its website's
 * address without a store code in it and is not the website's default store view
 */
class StoreViewAddressTest extends TestCase
{
    private const DEFAULT_VIEW = 1;
    private const SECOND_VIEW = 2;

    public function testAStoreViewSharingItsWebsitesAddressIsNamedBeforeTheFragment(): void
    {
        $address = 'https://shop.example/?consent_test=1#hryvinskyi-consent-check=t';

        self::assertSame(
            'https://shop.example/?consent_test=1&___store=second#hryvinskyi-consent-check=t',
            $this->address()->reach(self::SECOND_VIEW, $address)
        );
        self::assertSame('/gear.html?___store=second', $this->address()->reach(self::SECOND_VIEW, '/gear.html'));
    }

    public function testTheWebsitesDefaultStoreViewIsReachedByItsAddressAlone(): void
    {
        self::assertSame('https://shop.example/', $this->address()->reach(self::DEFAULT_VIEW, 'https://shop.example/'));
    }

    public function testAStoreViewWhoseAddressCarriesItsCodeIsLeftAsItIs(): void
    {
        self::assertSame(
            'https://shop.example/second/',
            $this->address(storeCodeInUrl: true)->reach(self::SECOND_VIEW, 'https://shop.example/second/')
        );
    }

    public function testTheAdminStoreAndAStoreViewThatDoesNotExistAreLeftAsTheyAre(): void
    {
        self::assertSame('/', $this->address()->reach(0, '/'));
        self::assertSame('/', $this->address()->reach(9, '/'));
    }

    /**
     * The service over a website with two store views; the first is the website's default
     *
     * @param bool $storeCodeInUrl
     * @return StoreViewAddress
     */
    private function address(bool $storeCodeInUrl = false): StoreViewAddress
    {
        $views = [];
        foreach ([self::DEFAULT_VIEW => 'default', self::SECOND_VIEW => 'second'] as $id => $code) {
            $view = $this->createStub(Store::class);
            $view->method('getCode')->willReturn($code);
            $view->method('getWebsiteId')->willReturn(1);
            $view->method('isUseStoreInUrl')->willReturn($storeCodeInUrl);
            $views[$id] = $view;
        }
        $website = $this->createStub(WebsiteInterface::class);
        $website->method('getDefaultGroupId')->willReturn(1);
        $group = $this->createStub(GroupInterface::class);
        $group->method('getDefaultStoreId')->willReturn(self::DEFAULT_VIEW);
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturnCallback(
            static fn (int $id): Store => $views[$id] ?? throw NoSuchEntityException::singleField('store_id', $id)
        );
        $stores->method('getWebsite')->willReturn($website);
        $stores->method('getGroup')->willReturn($group);

        return new StoreViewAddress($stores);
    }
}
