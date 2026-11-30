<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Runtime\Optional;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Runtime\DeclaredList;
use Hryvinskyi\CookieConsent\Model\Runtime\DeclaredListInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The declared list through the real container, tracker table and cache type: built from the seeded catalogue,
 * read warm without a query, and built again after a tracker save and the flush it announces
 */
#[DbIsolation(true)]
class DeclaredListTest extends TestCase
{
    /**
     * The seeded catalogue's list, printed into every page, rounded up to the next whole kilobyte
     *
     * Measured on the seeded catalogues at 44 entries, 2 362 bytes, 421 gzipped: each platform storage namespace is
     * declared once for each of the three stores it is written to.
     */
    private const LIST_BUDGET_BYTES = 3 * 1024;

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $cacheType;

    protected function setUp(): void
    {
        $this->cacheType = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->list()->forget();
    }

    protected function tearDown(): void
    {
        $this->profiler()->setEnabled(false);
        $this->change()->announce();
        $this->change()->flush();
        $this->list()->forget();
        $this->cacheType->restore();
    }

    public function testTheSeededListHoldsTheEssentialTrackersAndOnlyKindsAScriptCanSee(): void
    {
        $storeId = $this->defaultStoreId();
        $essential = $this->get(StorefrontPolicyInterface::class)->forStore($storeId)->getEssentialCode();

        $list = $this->list()->forStore($storeId);

        self::assertContains(['form_key', 'cookie', $essential], $list);
        self::assertContains(['hryvinskyi_cookie_consent', 'cookie', $essential], $list);
        foreach ($list as $entry) {
            self::assertContains($entry[1], ['cookie', 'local_storage', 'session_storage']);
        }
        $json = json_encode($list, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        self::assertLessThanOrEqual(
            self::LIST_BUDGET_BYTES,
            strlen($json),
            sprintf(
                'The declared list holds %d entries, %d bytes, %d gzipped.',
                count($list),
                strlen($json),
                strlen((string) gzencode($json, 9))
            )
        );
    }

    public function testAWarmReadRunsNoQuery(): void
    {
        $storeId = $this->defaultStoreId();
        $cold = $this->list()->forStore($storeId);
        $this->list()->forget();

        $profiler = $this->profiler();
        $profiler->clear();
        $profiler->setEnabled(true);
        $warm = $this->list()->forStore($storeId);
        $profiler->setEnabled(false);

        self::assertSame($cold, $warm);
        self::assertSame(0, (int) $profiler->getTotalNumQueries());
    }

    public function testATrackerSaveFollowedByAFlushChangesTheList(): void
    {
        $storeId = $this->defaultStoreId();
        $before = $this->list()->forStore($storeId);
        self::assertNotContains(['_cc_list_test_*', 'local_storage', 'marketing'], $before);

        $this->get(TrackerRepositoryInterface::class)->save(
            $this->get(TrackerFactoryInterface::class)
                ->manual('_cc_list_test_*', StorageKind::LocalStorage, 'marketing')
        );
        self::assertSame($before, $this->list()->forStore($storeId), 'A save only announces.');
        $this->change()->flush();

        $after = $this->list()->forStore($storeId);
        self::assertContains(['_cc_list_test_*', 'local_storage', 'marketing'], $after);
        self::assertCount(count($before) + 1, $after);
    }

    public function testATrackerOfAKindNoScriptSeesIsNotListed(): void
    {
        $storeId = $this->defaultStoreId();
        $this->get(TrackerRepositoryInterface::class)->save(
            $this->get(TrackerFactoryInterface::class)
                ->manual('_cc_list_test_db', StorageKind::IndexedDb, 'marketing')
        );
        $this->change()->flush();

        foreach ($this->list()->forStore($storeId) as $entry) {
            self::assertNotSame('_cc_list_test_db', $entry[0]);
        }
    }

    private function list(): DeclaredList
    {
        $list = $this->get(DeclaredListInterface::class);
        self::assertInstanceOf(DeclaredList::class, $list);

        return $list;
    }

    private function change(): PolicyChangeInterface
    {
        return $this->get(PolicyChangeInterface::class);
    }

    private function profiler(): \Zend_Db_Profiler
    {
        $connection = $this->get(ResourceConnection::class)->getConnection();
        self::assertInstanceOf(\Zend_Db_Adapter_Abstract::class, $connection);

        return $connection->getProfiler();
    }

    private function defaultStoreId(): int
    {
        return (int) $this->get(StoreManagerInterface::class)->getDefaultStoreView()?->getId();
    }

    /**
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function get(string $type): object
    {
        $instance = Bootstrap::getObjectManager()->get($type);
        self::assertInstanceOf($type, $instance);

        return $instance;
    }
}
