<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Cookie;

use Hryvinskyi\CookieConsent\Model\Cookie\CookieAttributesInterface;
use Hryvinskyi\CookieConsent\Model\Cookie\StoreCookieAttributes;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The consent cookie's attributes come from the store's own cookie settings and base address
 */
#[AppArea('frontend')]
class StoreCookieAttributesTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->store()->_resetState();
    }

    protected function tearDown(): void
    {
        $this->store()->_resetState();
    }

    #[Config('web/unsecure/base_url', 'http://shop.example/', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(StoreCookieAttributes::XML_PATH_COOKIE_PATH, '', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(StoreCookieAttributes::XML_PATH_COOKIE_DOMAIN, '', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithNothingSetThePathIsTheBasePathAndTheCookieIsNotSecureOverHttp(): void
    {
        $attributes = $this->attributes()->forStore((int) $this->store()->getId());

        self::assertSame('hryvinskyi_cookie_consent', $attributes->getName());
        self::assertSame('/', $attributes->getPath());
        self::assertSame('', $attributes->getDomain());
        self::assertFalse($attributes->isSecure());
        self::assertSame('Lax', $attributes->getSameSite());
    }

    #[Config('web/unsecure/base_url', 'https://shop.example/', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(StoreCookieAttributes::XML_PATH_COOKIE_PATH, ' /shop ', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(StoreCookieAttributes::XML_PATH_COOKIE_DOMAIN, '.shop.example', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheStoresCookieSettingsAndAnHttpsBaseAddressAreUsed(): void
    {
        $attributes = $this->attributes()->forStore((int) $this->store()->getId());

        self::assertSame('/shop', $attributes->getPath());
        self::assertSame('.shop.example', $attributes->getDomain());
        self::assertTrue($attributes->isSecure());
    }

    private function attributes(): CookieAttributesInterface
    {
        $attributes = $this->objectManager->get(CookieAttributesInterface::class);
        self::assertInstanceOf(StoreCookieAttributes::class, $attributes);

        return $attributes;
    }

    private function store(): Store
    {
        $storeManager = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);
        $store = $storeManager->getStore('default');
        self::assertInstanceOf(Store::class, $store);

        return $store;
    }
}
