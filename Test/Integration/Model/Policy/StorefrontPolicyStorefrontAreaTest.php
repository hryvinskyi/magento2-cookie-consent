<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Policy;

use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SnapshotTableRows;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A storefront request reads the policy with its hash and stores no snapshot, however cold the cache
 *
 * The module's cache type is switched on and emptied for the test and put back afterwards, emptied again.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class StorefrontPolicyStorefrontAreaTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $cacheType;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->cacheType = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->shared()->_resetState();
    }

    protected function tearDown(): void
    {
        $change = $this->objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);
        $change->flush();
        $this->shared()->_resetState();
        $this->cacheType->restore();
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAColdReadReturnsAHashAndAddsNoSnapshot(): void
    {
        $rows = $this->objectManager->get(SnapshotTableRows::class);
        self::assertInstanceOf(SnapshotTableRows::class, $rows);
        $before = $rows->count();

        $policy = $this->shared()->forStore($this->defaultStoreId());

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/D', $policy->getHash());
        self::assertSame($before, $rows->count());
        self::assertSame(
            $policy->getHash(),
            $this->shared()->cachedFor($this->defaultStoreId())?->getHash(),
            'The cache keeps the hash with the policy.'
        );
    }

    private function shared(): StorefrontPolicy
    {
        $reader = $this->objectManager->get(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicy::class, $reader);

        return $reader;
    }

    private function defaultStoreId(): int
    {
        $storeManager = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getDefaultStoreView()?->getId();
    }
}
