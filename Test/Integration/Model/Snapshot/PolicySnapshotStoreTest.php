<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Snapshot;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotDocumentInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SecondStoreTranslation;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SnapshotTableRows;
use Magento\Framework\ObjectManagerInterface;
use Magento\PageCache\Model\Cache\Type as PageCache;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Snapshots through the real container, database and caches: stored once per content, a new one after an announced
 * change, and read back as the policy each one holds
 *
 * Every row a test stores is rolled back with its transaction, the translation a test writes too, and the
 * translation cache is cleaned when the test ends. The module's cache type and the page cache are
 * switched on and emptied for each test and put back afterwards; the shared reader is reset and the announcements a
 * test made are flushed, so no test sees another's policy.
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class PolicySnapshotStoreTest extends TestCase
{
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

    public function testEnsuringTwiceStoresOneRowOfTheCanonicalBytesUnderTheirHash(): void
    {
        $storeId = $this->defaultStoreId();
        $before = $this->rows()->count($storeId);

        $hash = $this->store()->ensure($storeId);
        self::assertSame($hash, $this->store()->ensure($storeId));

        self::assertSame($before + 1, $this->rows()->count($storeId));
        $document = $this->documents()->forStore($storeId)->getDocument();
        $row = $this->rows()->row($storeId, $hash);
        self::assertNotNull($row);
        self::assertSame($document, $row['document']);
        self::assertSame(hash('sha256', $document), $hash);
        self::assertIsNumeric($row['revision']);
        self::assertSame($this->policyRevision($storeId), (int) $row['revision']);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testATextEditThatIsFlushedStoresASecondSnapshotAndLeavesTheFirst(): void
    {
        $storeId = $this->defaultStoreId();
        $old = $this->store()->ensure($storeId);
        $oldRow = $this->rows()->row($storeId, $old);

        $repository = $this->repository();
        $repository->save($repository->getByCode('statistics')->setText(0, 'Analytics', 'Counted visits'));
        $this->policyChange()->flush();

        $hashes = $this->rows()->hashes($storeId);
        $new = $hashes[count($hashes) - 1];
        self::assertNotSame($old, $new);
        self::assertSame($oldRow, $this->rows()->row($storeId, $old), 'A stored snapshot is never changed.');
        self::assertSame('Statistics', $this->statisticsName($this->store()->policyFor($storeId, $old)));
        self::assertSame('Analytics', $this->statisticsName($this->store()->policyFor($storeId, $new)));
        self::assertSame($new, $this->store()->ensure($storeId), 'The flush stored what the store asks now.');
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAfterAFlushTheReaderCarriesTheHashTheFlushStored(): void
    {
        $storeId = $this->defaultStoreId();
        $repository = $this->repository();
        $repository->save($repository->getByCode('marketing')->setText(0, 'Advertising', 'Ads that follow you'));
        $before = $this->rows()->count($storeId);

        $this->policyChange()->flush();

        self::assertSame($before + 1, $this->rows()->count($storeId));
        $hashes = $this->rows()->hashes($storeId);
        $stored = $hashes[count($hashes) - 1];
        self::assertSame($stored, $this->fresh()->forStore($storeId)->getHash());
        self::assertSame($stored, $this->shared()->forStore($storeId)->getHash());
        self::assertNotNull($this->store()->find($storeId, $stored));
    }

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    #[Config('general/locale/code', 'de_DE', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testAFlushOfEveryStoreStoresEachStoresOwnWording(): void
    {
        $default = $this->defaultStoreId();
        $second = SecondStoreTranslation::storeId();
        SecondStoreTranslation::write();
        $before = [$this->rows()->count($default), $this->rows()->count($second)];

        $this->policyChange()->announce();
        $this->policyChange()->flush();

        self::assertSame($before[0] + 1, $this->rows()->count($default));
        self::assertSame($before[1] + 1, $this->rows()->count($second));
        $defaultHashes = $this->rows()->hashes($default);
        $secondHashes = $this->rows()->hashes($second);
        $defaultPolicy = $this->store()->policyFor($default, $defaultHashes[count($defaultHashes) - 1]);
        $secondPolicy = $this->store()->policyFor($second, $secondHashes[count($secondHashes) - 1]);
        self::assertSame('Statistics', $this->statisticsName($defaultPolicy));
        self::assertSame(SecondStoreTranslation::TRANSLATION, $this->statisticsName($secondPolicy));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAFlushStoresNoSnapshotForAStoreWhereTheModuleIsOff(): void
    {
        $storeId = $this->defaultStoreId();
        $repository = $this->repository();
        $repository->save($repository->getByCode('marketing')->setText(0, 'Advertising', 'Ads that follow you'));
        $before = $this->rows()->count($storeId);

        $this->policyChange()->flush();

        self::assertSame($before, $this->rows()->count($storeId));
    }

    public function testAnUnknownOrMalformedHashIsNothing(): void
    {
        $storeId = $this->defaultStoreId();
        $hash = $this->store()->ensure($storeId);

        self::assertNull($this->store()->policyFor($storeId, str_repeat('0', 64)));
        self::assertNull($this->store()->policyFor($storeId, strtoupper($hash)));
        self::assertNull($this->store()->policyFor($storeId, substr($hash, 1)));
        self::assertNull($this->store()->find($storeId, $hash . "\n"));
        self::assertNull($this->store()->policyFor(987654, $hash));
        self::assertNotNull($this->store()->policyFor($storeId, $hash));
    }

    private function statisticsName(?PolicyInterface $policy): string
    {
        self::assertNotNull($policy);
        foreach ($policy->getCategories() as $category) {
            if ($category->getCode() === 'statistics') {
                return $category->getName();
            }
        }

        self::fail('The statistics category is not in the policy.');
    }

    private function policyRevision(int $storeId): int
    {
        return $this->fresh()->forStore($storeId)->getRevision();
    }

    private function store(): PolicySnapshotStoreInterface
    {
        $store = $this->objectManager->get(PolicySnapshotStoreInterface::class);
        self::assertInstanceOf(PolicySnapshotStoreInterface::class, $store);

        return $store;
    }

    private function documents(): SnapshotDocumentInterface
    {
        $documents = $this->objectManager->get(SnapshotDocumentInterface::class);
        self::assertInstanceOf(SnapshotDocumentInterface::class, $documents);

        return $documents;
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

    private function shared(): StorefrontPolicy
    {
        $reader = $this->objectManager->get(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicy::class, $reader);

        return $reader;
    }

    private function policyChange(): PolicyChangeInterface
    {
        $change = $this->objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);

        return $change;
    }

    private function repository(): CategoryRepositoryInterface
    {
        $repository = $this->objectManager->get(CategoryRepositoryInterface::class);
        self::assertInstanceOf(CategoryRepositoryInterface::class, $repository);

        return $repository;
    }

    private function defaultStoreId(): int
    {
        $storeManager = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getDefaultStoreView()?->getId();
    }
}
