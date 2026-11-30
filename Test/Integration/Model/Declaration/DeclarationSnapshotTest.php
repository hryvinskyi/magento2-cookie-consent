<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\Snapshot\SectionPoolInterface;
use Hryvinskyi\CookieConsent\Model\Snapshot\Section\DeclarationSection;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SnapshotTableRows;
use Magento\Framework\ObjectManagerInterface;
use Magento\PageCache\Model\Cache\Type as PageCache;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The policy hash covers the declaration: a tracker added and flushed stores a new snapshot whose declaration
 * section holds it, the reader carries the new hash, and the old snapshot still answers for the old hash
 *
 * Every row a test stores, snapshots included, is rolled back with its transaction. The module's cache type and the
 * page cache are switched on and emptied for each test and put back afterwards; the shared policy reader is reset
 * and the announcements a test made are flushed, so no test sees another's policy. Each of those steps runs
 * whatever the test's outcome and whatever another step did.
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class DeclarationSnapshotTest extends TestCase
{
    private const PATTERN = '_cc_declaration_snapshot';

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
        $this->sharedPolicy()->_resetState();
    }

    protected function tearDown(): void
    {
        $failure = null;
        $steps = [fn () => $this->policyChange()->flush(), fn () => $this->sharedPolicy()->_resetState()];
        foreach ($this->cacheTypes as $cacheType) {
            $steps[] = fn () => $cacheType->restore();
        }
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

    public function testTheSnapshotHasADeclarationSection(): void
    {
        $sections = $this->objectManager->get(SectionPoolInterface::class);
        self::assertInstanceOf(SectionPoolInterface::class, $sections);

        self::assertInstanceOf(DeclarationSection::class, $sections->sections()[DeclarationSection::CODE] ?? null);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testATrackerAddedAndFlushedChangesTheHashAndStoresANewSnapshot(): void
    {
        $storeId = $this->defaultStoreId();
        $old = $this->snapshots()->ensure($storeId);
        self::assertSame($old, $this->freshPolicy()->forStore($storeId)->getHash());
        $before = $this->rows()->count($storeId);

        $this->repository()->save(
            $this->trackers()->manual(
                self::PATTERN,
                StorageKind::LocalStorage,
                'marketing',
                'Ads',
                'https://ads.example/privacy',
                'Shows ads that follow you.',
                '30 days'
            )
        );
        $this->policyChange()->flush();

        self::assertSame($before + 1, $this->rows()->count($storeId), 'The flush stored a new snapshot.');
        $hashes = $this->rows()->hashes($storeId);
        $new = $hashes[count($hashes) - 1];
        self::assertNotSame($old, $new);
        self::assertSame($new, $this->freshPolicy()->forStore($storeId)->getHash());
        self::assertSame($new, $this->sharedPolicy()->forStore($storeId)->getHash());
        self::assertNotNull($this->snapshots()->policyFor($storeId, $old), 'The old snapshot still answers.');
        self::assertNotNull($this->snapshots()->policyFor($storeId, $new));

        $snapshot = $this->snapshots()->find($storeId, $new);
        self::assertNotNull($snapshot);
        $document = json_decode($snapshot->getDocument(), true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($document);
        self::assertContains(
            [
                'kind' => 'local_storage',
                'pattern' => self::PATTERN,
                'provider' => 'Ads',
                'providerUrl' => 'https://ads.example/privacy',
                'purpose' => 'Shows ads that follow you.',
                'retention' => '30 days',
            ],
            $this->sectionTrackers($document, 'marketing')
        );
        $oldSnapshot = $this->snapshots()->find($storeId, $old);
        self::assertNotNull($oldSnapshot);
        self::assertStringNotContainsString(self::PATTERN, $oldSnapshot->getDocument());
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testATrackerMovedToAnotherCategoryChangesTheHash(): void
    {
        $storeId = $this->defaultStoreId();
        $saved = $this->repository()->save(
            $this->trackers()->manual(self::PATTERN, StorageKind::Cookie, 'statistics', 'Shop')
        );
        $this->policyChange()->flush();
        $before = $this->freshPolicy()->forStore($storeId)->getHash();

        $this->repository()->save($saved->setCategoryCode('marketing'));
        $this->policyChange()->flush();

        self::assertNotSame($before, $this->freshPolicy()->forStore($storeId)->getHash());
    }

    /**
     * The trackers a snapshot document's declaration section holds under a category
     *
     * @param array<mixed> $document
     * @param string $code
     * @return list<mixed>
     */
    private function sectionTrackers(array $document, string $code): array
    {
        $sections = $document['sections'] ?? null;
        self::assertIsArray($sections);
        $declaration = $sections[DeclarationSection::CODE] ?? null;
        self::assertIsArray($declaration);
        $categories = $declaration['categories'] ?? null;
        self::assertIsArray($categories);
        foreach ($categories as $category) {
            self::assertIsArray($category);
            if (($category['code'] ?? null) === $code) {
                $trackers = $category['trackers'] ?? null;
                self::assertIsArray($trackers);

                return array_values($trackers);
            }
        }

        self::fail('The declaration section has no category ' . $code . '.');
    }

    private function snapshots(): PolicySnapshotStoreInterface
    {
        $store = $this->objectManager->get(PolicySnapshotStoreInterface::class);
        self::assertInstanceOf(PolicySnapshotStoreInterface::class, $store);

        return $store;
    }

    private function rows(): SnapshotTableRows
    {
        $rows = $this->objectManager->get(SnapshotTableRows::class);
        self::assertInstanceOf(SnapshotTableRows::class, $rows);

        return $rows;
    }

    private function freshPolicy(): StorefrontPolicyInterface
    {
        $reader = $this->objectManager->create(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicyInterface::class, $reader);

        return $reader;
    }

    private function sharedPolicy(): StorefrontPolicy
    {
        $reader = $this->objectManager->get(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicy::class, $reader);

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

    private function defaultStoreId(): int
    {
        $storeManager = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getDefaultStoreView()?->getId();
    }
}
