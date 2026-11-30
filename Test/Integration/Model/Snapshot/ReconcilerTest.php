<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Snapshot;

use Hryvinskyi\CookieConsent\Api\PolicyCacheTagInterface;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;
use Hryvinskyi\CookieConsent\Api\SnapshotReconcilerInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\LocaleWithoutWording;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SecondStoreTranslation;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SnapshotTableRows;
use Magento\Framework\ObjectManagerInterface;
use Magento\PageCache\Model\Cache\Type as PageCache;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A translation that arrives without a save changes what a store asks; the reconciler stores the new snapshot and
 * drops that store's cached policy and pages, and only that store's
 *
 * The second store's locale is one no translation file speaks, so its policy names the category by the source phrase
 * until the stored translation arrives. The translation row and every snapshot row are rolled back with the test's
 * transaction; the translation cache is cleaned when the test ends. The module's cache type and the page cache are
 * switched on and emptied for the test and put back afterwards, emptied again.
 */
#[AppArea('crontab')]
#[AppIsolation(true)]
#[DbIsolation(true)]
class ReconcilerTest extends TestCase
{
    private const DEFAULT_PAGE = 'hryvinskyi_cookie_consent_test_reconciled_default';
    private const SECOND_PAGE = 'hryvinskyi_cookie_consent_test_reconciled_second';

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
            new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER),
            new CacheTypeSwitch(PageCache::TYPE_IDENTIFIER),
        ];
        $this->shared()->_resetState();
    }

    protected function tearDown(): void
    {
        $this->policyChange()->flush();
        $this->shared()->_resetState();
        SecondStoreTranslation::cleanCache();
        foreach ($this->cacheTypes as $cacheType) {
            $cacheType->restore();
        }
    }

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('system/full_page_cache/caching_application', '1')]
    #[Config('general/locale/code', LocaleWithoutWording::LOCALE, ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testATranslationThatArrivesWithoutASaveIsReconciled(): void
    {
        LocaleWithoutWording::assertNoWordingFor([LocaleWithoutWording::STATISTICS]);
        $second = SecondStoreTranslation::storeId();
        $default = $this->defaultStoreId();
        $this->reconciler()->reconcile();
        $oldHash = $this->fresh()->forStore($second)->getHash();
        $defaultHash = $this->fresh()->forStore($default)->getHash();
        self::assertNotNull($this->snapshots()->find($second, $oldHash));
        self::assertSame(LocaleWithoutWording::STATISTICS, $this->statisticsName($second));
        $pages = $this->pageCache();
        self::assertTrue($pages->save('default page', self::DEFAULT_PAGE, [$this->tag()->forStore($default)]));
        self::assertTrue($pages->save('second page', self::SECOND_PAGE, [$this->tag()->forStore($second)]));
        $hashesBefore = $this->rows()->hashes($second);

        LocaleWithoutWording::writeStatistics();
        $this->reconciler()->reconcile();

        $hashes = $this->rows()->hashes($second);
        self::assertCount(count($hashesBefore) + 1, $hashes);
        $newHash = $hashes[count($hashes) - 1];
        self::assertNotSame($oldHash, $newHash);
        self::assertNotNull($this->snapshots()->find($second, $oldHash), 'The old snapshot stays.');
        self::assertNull($this->cached()->cachedFor($second), 'The stale cached policy is gone.');
        self::assertFalse($pages->load(self::SECOND_PAGE), 'The pages that printed it are gone.');
        self::assertSame('default page', $pages->load(self::DEFAULT_PAGE), 'Another store keeps its pages.');
        self::assertSame($defaultHash, $this->cached()->cachedFor($default)?->getHash());

        $rebuilt = $this->fresh()->forStore($second);
        self::assertSame($newHash, $rebuilt->getHash());
        self::assertSame(LocaleWithoutWording::STATISTICS_TRANSLATION, $this->statisticsName($second));
        self::assertSame($newHash, $this->cached()->cachedFor($second)?->getHash());
    }

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testAStoreWhereTheModuleIsOffGetsNoSnapshot(): void
    {
        $second = SecondStoreTranslation::storeId();
        $before = $this->rows()->count($second);

        $this->reconciler()->reconcile();

        self::assertSame($before, $this->rows()->count($second));
    }

    private function statisticsName(int $storeId): string
    {
        foreach ($this->fresh()->forStore($storeId)->getCategories() as $category) {
            if ($category->getCode() === 'statistics') {
                return $category->getName();
            }
        }

        self::fail('The statistics category is not in the policy.');
    }

    private function reconciler(): SnapshotReconcilerInterface
    {
        $reconciler = $this->objectManager->get(SnapshotReconcilerInterface::class);
        self::assertInstanceOf(SnapshotReconcilerInterface::class, $reconciler);

        return $reconciler;
    }

    private function snapshots(): PolicySnapshotStoreInterface
    {
        $snapshots = $this->objectManager->get(PolicySnapshotStoreInterface::class);
        self::assertInstanceOf(PolicySnapshotStoreInterface::class, $snapshots);

        return $snapshots;
    }

    private function rows(): SnapshotTableRows
    {
        $rows = $this->objectManager->get(SnapshotTableRows::class);
        self::assertInstanceOf(SnapshotTableRows::class, $rows);

        return $rows;
    }

    private function fresh(): StorefrontPolicyInterface
    {
        $reader = $this->objectManager->create(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicyInterface::class, $reader);

        return $reader;
    }

    private function cached(): StorefrontPolicy
    {
        $reader = $this->objectManager->create(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicy::class, $reader);

        return $reader;
    }

    private function shared(): StorefrontPolicy
    {
        $reader = $this->objectManager->get(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicy::class, $reader);

        return $reader;
    }

    private function pageCache(): PageCache
    {
        $cache = $this->objectManager->get(PageCache::class);
        self::assertInstanceOf(PageCache::class, $cache);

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
