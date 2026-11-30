<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\PolicyChange;

use Hryvinskyi\CookieConsent\Api\PolicyCacheTagInterface;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SecondStoreTranslation;
use Magento\Framework\ObjectManagerInterface;
use Magento\PageCache\Model\Cache\Type as PageCache;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A flush cleans the built-in page cache and the module's cache of the announced stores, and only of those
 *
 * Both cache types are switched on for the test and put back afterwards, emptied; the entries the test writes go
 * with them. What earlier tests of the run announced is flushed first, so only this test's announcement counts.
 */
#[DbIsolation(true)]
class PolicyChangeFlushTest extends TestCase
{
    private const DEFAULT_PAGE = 'hryvinskyi_cookie_consent_test_page_default';
    private const SECOND_PAGE = 'hryvinskyi_cookie_consent_test_page_second';

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var list<CacheTypeSwitch>
     */
    private array $cacheTypes = [];

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->policyChange()->flush();
        $this->cacheTypes = [
            new CacheTypeSwitch(PageCache::TYPE_IDENTIFIER),
            new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER),
        ];
    }

    protected function tearDown(): void
    {
        foreach ($this->cacheTypes as $cacheType) {
            $cacheType->restore();
        }
    }

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('system/full_page_cache/caching_application', '1')]
    public function testOnlyTheAnnouncedStoresPagesAndPoliciesAreCleaned(): void
    {
        $defaultTag = $this->tag()->forStore($this->defaultStoreId());
        $secondTag = $this->tag()->forStore(SecondStoreTranslation::storeId());
        $pages = $this->pageCache();
        self::assertTrue($pages->save('default page', self::DEFAULT_PAGE, [$defaultTag]));
        self::assertTrue($pages->save('second page', self::SECOND_PAGE, [$secondTag]));
        $this->consentCache()->save('default_policy', 'default policy', [$defaultTag]);
        $this->consentCache()->save('second_policy', 'second policy', [$secondTag]);

        $change = $this->policyChange();
        $change->announce([$this->defaultStoreId()]);
        self::assertSame('default page', $pages->load(self::DEFAULT_PAGE), 'An announcement cleans nothing yet.');
        $change->flush();

        self::assertFalse($pages->load(self::DEFAULT_PAGE));
        self::assertSame('second page', $pages->load(self::SECOND_PAGE));
        self::assertNull($this->consentCache()->load('default_policy'));
        self::assertSame('second policy', $this->consentCache()->load('second_policy'));
    }

    private function pageCache(): PageCache
    {
        $cache = $this->objectManager->get(PageCache::class);
        self::assertInstanceOf(PageCache::class, $cache);

        return $cache;
    }

    private function consentCache(): ConsentCacheInterface
    {
        $cache = $this->objectManager->get(ConsentCacheInterface::class);
        self::assertInstanceOf(ConsentCacheInterface::class, $cache);

        return $cache;
    }

    private function tag(): PolicyCacheTagInterface
    {
        $tag = $this->objectManager->get(PolicyCacheTagInterface::class);
        self::assertInstanceOf(PolicyCacheTagInterface::class, $tag);

        return $tag;
    }

    private function policyChange(): PolicyChangeInterface
    {
        $change = $this->objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);

        return $change;
    }

    private function defaultStoreId(): int
    {
        $storeManager = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getDefaultStoreView()?->getId();
    }
}
