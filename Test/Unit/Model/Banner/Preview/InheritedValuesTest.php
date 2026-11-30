<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Banner\Preview;

use Hryvinskyi\CookieConsent\Model\Banner\Preview\InheritedValues;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * A store view inherits its website's values, a website the default ones, the default scope nothing; a setting
 * without a value inherits an empty one, and a store view that does not exist nothing
 */
class InheritedValuesTest extends TestCase
{
    private const LOOK = 'hryvinskyi_cookie_consent/banner/look';
    private const TITLE = 'hryvinskyi_cookie_consent/texts/title';

    public function testAStoreViewInheritsItsWebsitesValues(): void
    {
        $config = new ScopeConfigFake([self::LOOK => 'paper']);

        $values = (new InheritedValues($config, $this->stores(7)))->at(0, 3, [self::LOOK, self::TITLE]);

        self::assertSame([self::LOOK => 'paper', self::TITLE => ''], $values);
        self::assertSame([
            [self::LOOK, ScopeInterface::SCOPE_WEBSITES, 7],
            [self::TITLE, ScopeInterface::SCOPE_WEBSITES, 7],
        ], $config->reads);
    }

    public function testAWebsiteInheritsTheDefaultValues(): void
    {
        $config = new ScopeConfigFake([self::LOOK => 'contrast']);

        $values = (new InheritedValues($config, $this->stores(7)))->at(2, 0, [self::LOOK]);

        self::assertSame([self::LOOK => 'contrast'], $values);
        self::assertSame([[self::LOOK, ScopeConfigInterface::SCOPE_TYPE_DEFAULT, null]], $config->reads);
    }

    public function testTheDefaultScopeInheritsNothing(): void
    {
        $config = new ScopeConfigFake([self::LOOK => 'ink']);

        self::assertSame([], (new InheritedValues($config, $this->stores(7)))->at(0, 0, [self::LOOK]));
        self::assertSame([], $config->reads);
    }

    public function testAStoreViewThatDoesNotExistInheritsNothing(): void
    {
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willThrowException(new NoSuchEntityException());

        self::assertSame([], (new InheritedValues(new ScopeConfigFake(), $stores))->at(0, 99, [self::LOOK]));
    }

    /**
     * @param int $websiteId the website of every store view
     * @return StoreManagerInterface
     */
    private function stores(int $websiteId): StoreManagerInterface
    {
        $store = $this->createStub(StoreInterface::class);
        $store->method('getWebsiteId')->willReturn($websiteId);
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($store);

        return $stores;
    }
}
