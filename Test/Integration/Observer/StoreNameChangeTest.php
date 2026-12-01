<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Observer;

use Hryvinskyi\CookieConsent\Api\DeclarationInterface;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Declaration\StoreDeclaration;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Saving the general settings in the admin cleans the cached cookie list when, and only when, the store's name
 * changed: through the real admin event configuration, the policy change and the module's cache
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class StoreNameChangeTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var CacheTypeSwitch|null
     */
    private ?CacheTypeSwitch $cacheType = null;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->policyChange()->flush();
        $this->cacheType = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
    }

    protected function tearDown(): void
    {
        try {
            $this->policyChange()->flush();
        } finally {
            $this->cacheType?->restore();
        }
    }

    public function testAChangedStoreNameCleansTheCachedCookieList(): void
    {
        $storeId = $this->cachedDeclaration();

        $this->saved(['general/store_information/name']);

        self::assertNull($this->cache()->load(StoreDeclaration::CACHE_ID_PREFIX . $storeId));
    }

    public function testASaveThatLeftTheStoreNameAsItWasKeepsTheCachedCookieList(): void
    {
        $storeId = $this->cachedDeclaration();

        $this->saved(['general/locale/code']);

        self::assertNotNull($this->cache()->load(StoreDeclaration::CACHE_ID_PREFIX . $storeId));
    }

    /**
     * Build and cache the default store view's cookie list; its store id
     *
     * @return int
     */
    private function cachedDeclaration(): int
    {
        $storeManager = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);
        $storeId = (int) $storeManager->getDefaultStoreView()?->getId();
        $reader = $this->objectManager->create(DeclarationInterface::class);
        self::assertInstanceOf(DeclarationInterface::class, $reader);
        $reader->forStore($storeId);
        self::assertNotNull($this->cache()->load(StoreDeclaration::CACHE_ID_PREFIX . $storeId));

        return $storeId;
    }

    /**
     * The admin's save of the general section at the default scope, changing these paths, up to the response
     *
     * @param list<string> $changedPaths
     * @return void
     */
    private function saved(array $changedPaths): void
    {
        $events = $this->objectManager->get(ManagerInterface::class);
        self::assertInstanceOf(ManagerInterface::class, $events);
        $events->dispatch(
            'admin_system_config_changed_section_general',
            ['website' => '', 'store' => '', 'changed_paths' => $changedPaths]
        );
        $this->policyChange()->flush();
    }

    private function cache(): ConsentCacheInterface
    {
        $cache = $this->objectManager->get(ConsentCacheInterface::class);
        self::assertInstanceOf(ConsentCacheInterface::class, $cache);

        return $cache;
    }

    private function policyChange(): PolicyChangeInterface
    {
        $policyChange = $this->objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $policyChange);

        return $policyChange;
    }
}
