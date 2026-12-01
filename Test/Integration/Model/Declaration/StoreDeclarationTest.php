<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclarationDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclarationTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\DeclarationInterface;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Declaration\StoreDeclaration;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Declaration\Fixture\TrackerPhraseTranslation;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Declaration\Fixture\TrackerRowsWriter;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The published declaration reader through the real container, database, translations and cache type
 *
 * Every row a test writes is rolled back with its transaction, the translation a test writes too, and the
 * translation cache is cleaned when the test ends. The module's cache type is switched on and emptied for each test
 * and put back afterwards; the shared reader is reset and the announcements a test made are flushed, so no test
 * sees another's declaration. Each of those steps runs whatever the test's outcome and whatever another step did.
 * The second fixture store is created before the test's transaction and deleted after it, for real: a test that
 * uses it isolates the application too, so the next one does not meet the stores the container still remembers.
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class StoreDeclarationTest extends TestCase
{
    private const OWN_PATTERN = '_cc_declaration_test';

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
        $this->shared()->_resetState();
    }

    protected function tearDown(): void
    {
        $failure = null;
        $steps = [
            fn () => $this->policyChange()->flush(),
            fn () => $this->shared()->_resetState(),
            fn () => TrackerPhraseTranslation::cleanCache(),
            fn () => $this->cacheType?->restore(),
        ];
        foreach ($steps as $step) {
            try {
                $step();
            } catch (\Throwable $e) {
                $failure ??= $e;
            }
        }
        if ($failure !== null) {
            throw $failure;
        }
    }

    #[Config('general/store_information/name', 'Northwind Lights', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheSeededPlatformTrackersAreDeclaredUnderTheirCategoriesWithTheirWording(): void
    {
        $declaration = $this->fresh()->forStore($this->defaultStoreId());

        self::assertSame(
            ['necessary', 'preferences', 'statistics', 'marketing'],
            array_map(
                static fn (DeclarationCategoryInterface $category): string => $category->getCode(),
                $declaration->getCategories()
            )
        );
        $formKey = $this->tracker($declaration, 'necessary', 'form_key', StorageKind::Cookie);
        self::assertSame('Northwind Lights', $formKey->getProvider(), 'The store sets it, by the store\'s name.');
        self::assertSame('Protects forms against forged requests.', $formKey->getPurpose());
        self::assertSame('1 day', $formKey->getRetention());
        $recent = $this->tracker($declaration, 'preferences', 'recently_viewed_product', StorageKind::LocalStorage);
        self::assertSame(TrackerPhraseTranslation::PHRASE, $recent->getPurpose());
        self::assertSame('Persistent', $recent->getRetention());
    }

    #[AppArea('adminhtml')]
    #[AppIsolation(true)]
    #[DbIsolation(true)]
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', 'de_DE', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testEachStoreReadsTheTrackersPhraseInItsOwnLanguage(): void
    {
        TrackerPhraseTranslation::write();
        $reader = $this->fresh();

        $second = $this->tracker(
            $reader->forStore(TrackerPhraseTranslation::storeId()),
            'preferences',
            'recently_viewed_product',
            StorageKind::LocalStorage
        );
        $default = $this->tracker(
            $reader->forStore($this->defaultStoreId()),
            'preferences',
            'recently_viewed_product',
            StorageKind::LocalStorage
        );

        self::assertSame(TrackerPhraseTranslation::TRANSLATION, $second->getPurpose());
        self::assertSame(TrackerPhraseTranslation::PHRASE, $default->getPurpose());
    }

    #[AppArea('adminhtml')]
    #[AppIsolation(true)]
    #[DbIsolation(true)]
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', 'de_DE', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testAStoreTextWinsOverTheDefaultTextWhichWinsOverThePhrase(): void
    {
        TrackerPhraseTranslation::write();
        $second = TrackerPhraseTranslation::storeId();
        $this->repository()->save(
            $this->trackers()->known(
                self::OWN_PATTERN,
                StorageKind::Cookie,
                'statistics',
                'Shop',
                'https://shop.example/privacy',
                TrackerPhraseTranslation::PHRASE,
                'Persistent',
                false
            )->setText(0, 'Default purpose', 'Default retention')->setText($second, 'Store purpose', '')
        );
        $this->policyChange()->flush();
        $reader = $this->fresh();

        $inSecond = $this->tracker($reader->forStore($second), 'statistics', self::OWN_PATTERN, StorageKind::Cookie);
        $inDefault = $this->tracker(
            $reader->forStore($this->defaultStoreId()),
            'statistics',
            self::OWN_PATTERN,
            StorageKind::Cookie
        );

        self::assertSame('Store purpose', $inSecond->getPurpose());
        self::assertSame('Default retention', $inSecond->getRetention(), 'The empty store field falls through.');
        self::assertSame('Default purpose', $inDefault->getPurpose());
        self::assertSame('https://shop.example/privacy', $inDefault->getProviderUrl());
    }

    public function testAColdReadIsTheSameNumberOfQueriesFor5And500TrackersAndAWarmOneIsNone(): void
    {
        $storeId = $this->defaultStoreId();
        $writer = $this->objectManager->get(TrackerRowsWriter::class);
        self::assertInstanceOf(TrackerRowsWriter::class, $writer);

        $writer->write(0, 5, 'statistics');
        $withFive = $this->coldQueries($storeId);
        self::assertCount(5, $this->bulk($this->fresh()->forStore($storeId)));

        $writer->write(5, 500, 'statistics');
        $withFiveHundred = $this->coldQueries($storeId);
        $declaration = $this->fresh()->forStore($storeId);
        self::assertCount(500, $this->bulk($declaration));

        self::assertSame($withFive, $withFiveHundred);
        self::assertGreaterThan(0, $withFive);

        $reader = $this->fresh();
        $profiler = $this->profiler();
        $profiler->clear();
        $profiler->setEnabled(true);
        try {
            $warm = $reader->forStore($storeId);
        } finally {
            $profiler->setEnabled(false);
        }
        self::assertSame(0, $profiler->getTotalNumQueries());
        self::assertCount(500, $this->bulk($warm));
    }

    public function testASavedTrackerIsReadOnlyOnceTheChangeIsFlushed(): void
    {
        $storeId = $this->defaultStoreId();
        self::assertNull($this->find($this->shared()->forStore($storeId), self::OWN_PATTERN));

        $this->repository()->save(
            $this->trackers()->manual(self::OWN_PATTERN, StorageKind::Cookie, 'marketing', 'Ads', '', 'Ads', '30 days')
        );
        self::assertNull(
            $this->find($this->fresh()->forStore($storeId), self::OWN_PATTERN),
            'Until the change is flushed, the cached declaration stands.'
        );

        $this->policyChange()->flush();

        self::assertNotNull($this->find($this->fresh()->forStore($storeId), self::OWN_PATTERN));
        self::assertNotNull($this->find($this->shared()->forStore($storeId), self::OWN_PATTERN));
    }

    /**
     * The queries of a read on a cold module cache, after one cold read warmed whatever else the read touches
     *
     * @param int $storeId
     * @return int
     */
    private function coldQueries(int $storeId): int
    {
        $this->emptyConsentCache();
        $this->fresh()->forStore($storeId);
        $this->emptyConsentCache();

        $reader = $this->fresh();
        $profiler = $this->profiler();
        $profiler->clear();
        $profiler->setEnabled(true);
        try {
            $reader->forStore($storeId);
        } finally {
            $profiler->setEnabled(false);
        }

        return $profiler->getTotalNumQueries();
    }

    /**
     * Empty the module's cache type, which the test switched on
     *
     * @return void
     */
    private function emptyConsentCache(): void
    {
        $typeList = $this->objectManager->get(TypeListInterface::class);
        self::assertInstanceOf(TypeListInterface::class, $typeList);
        $typeList->cleanType(ConsentCache::TYPE_IDENTIFIER);
    }

    /**
     * The trackers the bulk writer wrote
     *
     * @param DeclarationDataInterface $declaration
     * @return list<DeclarationTrackerInterface>
     */
    private function bulk(DeclarationDataInterface $declaration): array
    {
        $bulk = [];
        foreach ($declaration->getCategories() as $category) {
            foreach ($category->getTrackers() as $tracker) {
                if (str_starts_with($tracker->getPattern(), '_cc_declaration_bulk_')) {
                    $bulk[] = $tracker;
                }
            }
        }

        return $bulk;
    }

    private function tracker(
        DeclarationDataInterface $declaration,
        string $code,
        string $pattern,
        StorageKind $kind
    ): DeclarationTrackerInterface {
        foreach ($declaration->getCategories() as $category) {
            if ($category->getCode() !== $code) {
                continue;
            }
            foreach ($category->getTrackers() as $tracker) {
                if ($tracker->getPattern() === $pattern && $tracker->getStorageKind() === $kind) {
                    return $tracker;
                }
            }
        }

        self::fail('The ' . $kind->value . ' tracker ' . $pattern . ' is not declared under ' . $code . '.');
    }

    private function find(DeclarationDataInterface $declaration, string $pattern): ?DeclarationTrackerInterface
    {
        foreach ($declaration->getCategories() as $category) {
            foreach ($category->getTrackers() as $tracker) {
                if ($tracker->getPattern() === $pattern) {
                    return $tracker;
                }
            }
        }

        return null;
    }

    private function fresh(): DeclarationInterface
    {
        $reader = $this->objectManager->create(DeclarationInterface::class);
        self::assertInstanceOf(DeclarationInterface::class, $reader);

        return $reader;
    }

    private function shared(): StoreDeclaration
    {
        $reader = $this->objectManager->get(DeclarationInterface::class);
        self::assertInstanceOf(StoreDeclaration::class, $reader);

        return $reader;
    }

    private function repository(): TrackerRepositoryInterface
    {
        $repository = $this->objectManager->get(TrackerRepositoryInterface::class);
        self::assertInstanceOf(TrackerRepositoryInterface::class, $repository);

        return $repository;
    }

    private function trackers(): TrackerFactoryInterface
    {
        $factory = $this->objectManager->get(TrackerFactoryInterface::class);
        self::assertInstanceOf(TrackerFactoryInterface::class, $factory);

        return $factory;
    }

    private function policyChange(): PolicyChangeInterface
    {
        $change = $this->objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);

        return $change;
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
