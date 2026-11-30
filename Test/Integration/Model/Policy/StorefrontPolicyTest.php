<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Policy;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Category as CategoryResource;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Rule as RuleResource;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker as TrackerResource;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotDocumentInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SecondStoreTranslation;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The published policy reader through the real container, configuration, database and cache type
 *
 * The module's cache type is switched on and emptied for each test and put back afterwards; the shared reader is
 * reset and the announcements a test made are flushed, so no test sees another's policy.
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class StorefrontPolicyTest extends TestCase
{
    private const DAY = 86400;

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
        $this->policyChange()->flush();
        $this->shared()->_resetState();
        $this->cacheType->restore();
    }

    public function testTheDefaultStoreAsksAsShipped(): void
    {
        $policy = $this->fresh()->forStore($this->defaultStoreId());

        self::assertSame(ConsentModel::OptIn, $policy->getModel());
        self::assertSame($this->revision()->current(), $policy->getRevision());
        self::assertSame(365 * self::DAY, $policy->getLifetime());
        $documents = $this->objectManager->get(SnapshotDocumentInterface::class);
        self::assertInstanceOf(SnapshotDocumentInterface::class, $documents);
        self::assertSame($documents->forStore($this->defaultStoreId())->getHash(), $policy->getHash());
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/D', $policy->getHash());
        self::assertSame(
            [
                ['necessary', true, 'Necessary'],
                ['preferences', false, 'Preferences'],
                ['statistics', false, 'Statistics'],
                ['marketing', false, 'Marketing'],
            ],
            array_map(
                static fn (PolicyCategoryInterface $category): array => [
                    $category->getCode(),
                    $category->isEssential(),
                    $category->getName(),
                ],
                $policy->getCategories()
            )
        );
        self::assertSame(
            'These cookies help us understand how the store is used, so that we can improve it.',
            $policy->getCategories()[2]->getDescription()
        );
    }

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config(ConsentSettings::XML_PATH_MODEL, 'opt_out', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    #[Config(ConsentSettings::XML_PATH_LIFETIME_DAYS, '30', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testAStoreConfiguredOtherwiseGetsItsOwnPolicy(): void
    {
        $reader = $this->fresh();

        $second = $reader->forStore(SecondStoreTranslation::storeId());
        $default = $reader->forStore($this->defaultStoreId());

        self::assertSame(ConsentModel::OptOut, $second->getModel());
        self::assertSame(30 * self::DAY, $second->getLifetime());
        self::assertSame(ConsentModel::OptIn, $default->getModel());
        self::assertSame(365 * self::DAY, $default->getLifetime());
    }

    public function testAFreshReaderOnAWarmCacheRunsNoQuery(): void
    {
        $storeId = $this->defaultStoreId();
        $warmed = $this->fresh()->forStore($storeId);
        $reader = $this->fresh();

        $profiler = $this->profiler();
        $profiler->clear();
        $profiler->setEnabled(true);
        try {
            $policy = $reader->forStore($storeId);
        } finally {
            $profiler->setEnabled(false);
        }

        self::assertSame(0, $profiler->getTotalNumQueries());
        self::assertSame($warmed->getHash(), $policy->getHash());
        self::assertSame($warmed->getCodes(), $policy->getCodes());
        self::assertSame($warmed->getRevision(), $policy->getRevision());
    }

    public function testASavedCategoryChangesWhatIsReadOnlyOnceTheChangeIsFlushed(): void
    {
        $storeId = $this->defaultStoreId();
        self::assertSame('Statistics', $this->statisticsName($this->shared(), $storeId));

        $repository = $this->repository();
        $repository->save($repository->getByCode('statistics')->setText(0, 'Analytics', 'Counted visits'));

        self::assertSame(
            'Statistics',
            $this->statisticsName($this->fresh(), $storeId),
            'Until the change is flushed, the cached policy stands.'
        );
        self::assertSame('Statistics', $this->statisticsName($this->shared(), $storeId));

        $this->policyChange()->flush();

        self::assertSame('Analytics', $this->statisticsName($this->fresh(), $storeId));
        self::assertSame('Analytics', $this->statisticsName($this->shared(), $storeId));
    }

    public function testAPolicyWithoutItsEssentialCategoryIsUnavailableAndNotCached(): void
    {
        $storeId = $this->defaultStoreId();
        $resource = $this->objectManager->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        // The essential row is removed by hand, as only a hand edit could. The schema refuses that while trackers or
        // blocking rules name the category — the installation declares the platform's own trackers in it — so the
        // hand edit takes those rows out of the way first. The test's transaction puts all of them back.
        $connection = $resource->getConnection();
        foreach ([TrackerResource::TABLE, RuleResource::TABLE] as $table) {
            $connection->delete($resource->getTableName($table), ['category_code = ?' => 'necessary']);
        }
        $connection->delete(
            $resource->getTableName(CategoryResource::TABLE),
            ['code = ?' => 'necessary']
        );

        $exception = $this->unavailable($storeId);

        self::assertSame(PolicyUnavailableReason::InvalidPolicy, $exception->getReason());
        self::assertNotNull($exception->getPrevious());
        self::assertNull($this->cache()->load(StorefrontPolicy::CACHE_ID_PREFIX . $storeId));
    }

    public function testAStoreThatDoesNotExistHasNoPolicy(): void
    {
        self::assertSame(PolicyUnavailableReason::UnknownStore, $this->unavailable(987654)->getReason());
        self::assertSame(PolicyUnavailableReason::UnknownStore, $this->unavailable(0)->getReason());
    }

    private function unavailable(int $storeId): PolicyUnavailableException
    {
        try {
            $this->fresh()->forStore($storeId);
        } catch (PolicyUnavailableException $exception) {
            return $exception;
        }

        self::fail('A policy was built for store ' . $storeId . '.');
    }

    private function statisticsName(StorefrontPolicyInterface $reader, int $storeId): string
    {
        foreach ($reader->forStore($storeId)->getCategories() as $category) {
            if ($category->getCode() === 'statistics') {
                return $category->getName();
            }
        }

        self::fail('The statistics category is not in the policy.');
    }

    private function fresh(): StorefrontPolicyInterface
    {
        $reader = $this->objectManager->create(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicyInterface::class, $reader);

        return $reader;
    }

    private function shared(): StorefrontPolicy
    {
        $reader = $this->objectManager->get(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicy::class, $reader);

        return $reader;
    }

    private function cache(): ConsentCacheInterface
    {
        $cache = $this->objectManager->get(ConsentCacheInterface::class);
        self::assertInstanceOf(ConsentCacheInterface::class, $cache);

        return $cache;
    }

    private function policyChange(): PolicyChangeInterface
    {
        $change = $this->objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);

        return $change;
    }

    private function revision(): PolicyRevisionInterface
    {
        $revision = $this->objectManager->get(PolicyRevisionInterface::class);
        self::assertInstanceOf(PolicyRevisionInterface::class, $revision);

        return $revision;
    }

    private function repository(): CategoryRepositoryInterface
    {
        $repository = $this->objectManager->get(CategoryRepositoryInterface::class);
        self::assertInstanceOf(CategoryRepositoryInterface::class, $repository);

        return $repository;
    }

    private function profiler(): \Zend_Db_Profiler
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $connection = $resource->getConnection();
        self::assertInstanceOf(\Zend_Db_Adapter_Abstract::class, $connection);

        return $connection->getProfiler();
    }

    private function defaultStoreId(): int
    {
        $storeManager = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getDefaultStoreView()?->getId();
    }
}
