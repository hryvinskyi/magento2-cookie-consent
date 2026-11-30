<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettings;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredMatcher;
use Hryvinskyi\CookieConsent\Model\Observation\FlagUndeclarableNames;
use Hryvinskyi\CookieConsent\Model\Observation\KnownNames;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationReporter;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationReporterInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\RecordingConsentCache;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\FlagManager;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The reporter against the real container, database and cache
 *
 * The reporter writes nothing inside an open transaction, so these tests run without the isolating transaction and
 * remove what they stored: every observation they cause carries the test prefix, every tracker they save is
 * deleted, the counter's flag is put back as it was, the module's cache type is switched on, emptied and put back.
 */
#[DbIsolation(false)]
class ObservationReporterTest extends TestCase
{
    private const PREFIX = ObservationTableRows::PREFIX;

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $cacheType;

    /**
     * @var ObservationTableRows
     */
    private ObservationTableRows $rows;

    /**
     * @var RecordingConsentCache
     */
    private RecordingConsentCache $cache;

    /**
     * The count the flag held before the test; null when there was no flag
     *
     * @var int|null
     */
    private ?int $flagBefore;

    /**
     * @var list<int>
     */
    private array $trackerIds = [];

    /**
     * The id of the installation's default store view, where the reports of most tests come from
     *
     * @var int
     */
    private int $defaultStore;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->cacheType = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $rows = $this->objectManager->get(ObservationTableRows::class);
        self::assertInstanceOf(ObservationTableRows::class, $rows);
        $this->rows = $rows;
        $this->rows->removeTestRows();
        $cache = $this->objectManager->get(ConsentCacheInterface::class);
        self::assertInstanceOf(ConsentCacheInterface::class, $cache);
        $this->cache = new RecordingConsentCache($cache);
        $before = $this->flags()->getFlagData(FlagUndeclarableNames::FLAG_CODE);
        $this->flagBefore = is_int($before) ? $before : null;
        $this->defaultStore = $this->storeId('default');
    }

    protected function tearDown(): void
    {
        $trackers = $this->trackers();
        foreach ($this->trackerIds as $id) {
            $trackers->deleteById($id);
        }
        $this->policyChange()->flush();
        $this->rows->removeTestRows();
        if ($this->flagBefore === null) {
            $this->flags()->deleteFlag(FlagUndeclarableNames::FLAG_CODE);
        } else {
            $this->flags()->saveFlag(FlagUndeclarableNames::FLAG_CODE, $this->flagBefore);
        }
        $this->cacheType->restore();
    }

    public function testTheContainerGivesTheReporter(): void
    {
        self::assertInstanceOf(
            ObservationReporter::class,
            $this->objectManager->get(ObservationReporterInterface::class)
        );
    }

    public function testAReportInsertsAndTheSameReportAgainRunsNoQueryAndNoWriteOnAWarmCache(): void
    {
        $name = self::PREFIX . 'warm';
        $this->reporter()->report(
            $this->defaultStore,
            [$name],
            StorageKind::Cookie,
            Evidence::Server,
            '/page',
            'cdn.example.com'
        );

        $row = $this->rows->row(StorageKind::Cookie, $name);
        self::assertNotNull($row);
        self::assertSame('waiting', $row['status']);
        self::assertSame('server', $row['evidence']);
        self::assertSame('/page', $row['path']);
        self::assertSame('cdn.example.com', $row['initiator']);

        $reporter = $this->reporter();
        $saves = $this->cache->saves;
        $profiler = $this->profiler();
        $profiler->clear();
        $profiler->setEnabled(true);
        try {
            $reporter->report(
                $this->defaultStore,
                [$name],
                StorageKind::Cookie,
                Evidence::Server,
                '/page',
                'cdn.example.com'
            );
        } finally {
            $profiler->setEnabled(false);
        }

        self::assertSame(0, $profiler->getTotalNumQueries(), 'A name counted today costs no query.');
        self::assertSame(
            0,
            $profiler->getTotalNumQueries(\Zend_Db_Profiler::INSERT | \Zend_Db_Profiler::UPDATE
                | \Zend_Db_Profiler::DELETE)
        );
        self::assertSame($saves, $this->cache->saves, 'Nothing changed, so nothing is written to the cache.');
    }

    public function testANameATrackerDeclaresIsNotStored(): void
    {
        $name = self::PREFIX . 'declared';
        $this->declare($name);

        $this->reporter()->report($this->defaultStore, [$name], StorageKind::Cookie, Evidence::Server);

        self::assertNull($this->rows->row(StorageKind::Cookie, $name));
    }

    public function testDeclaringATrackerForAWaitingNameAndReportingItAgainRemovesTheObservation(): void
    {
        $name = self::PREFIX . 'late';
        $this->reporter()->report($this->defaultStore, [$name], StorageKind::LocalStorage, Evidence::Browser);
        self::assertNotNull($this->rows->row(StorageKind::LocalStorage, $name));

        $this->declare($name, StorageKind::LocalStorage);
        $this->policyChange()->flush();
        $this->reporter()->report($this->defaultStore, [$name], StorageKind::LocalStorage, Evidence::Browser);

        self::assertNull($this->rows->row(StorageKind::LocalStorage, $name));
    }

    public function testANameAnotherRequestStoredFirstEndsAsOneRowAndItsEvidenceRises(): void
    {
        $this->reporter()->report(
            $this->defaultStore,
            [self::PREFIX . 'first'],
            StorageKind::Cookie,
            Evidence::Browser
        );
        $name = self::PREFIX . 'raced';
        $this->rows->insert(StorageKind::Cookie, $name);

        $this->reporter()->report($this->defaultStore, [$name], StorageKind::Cookie, Evidence::Server);

        $row = $this->rows->row(StorageKind::Cookie, $name);
        self::assertNotNull($row);
        self::assertSame('server', $row['evidence']);
        self::assertSame(1, $this->rows->named($name));
    }

    public function testAnUndeclarableNameIsCountedInTheFlagAndNotStored(): void
    {
        $before = (new FlagUndeclarableNames($this->flags()))->total();

        $this->reporter()->report(
            $this->defaultStore,
            [self::PREFIX . 'no good', self::PREFIX . '*'],
            StorageKind::Cookie,
            Evidence::Browser
        );

        self::assertSame($before + 2, (new FlagUndeclarableNames($this->flags()))->total());
        self::assertSame(0, $this->rows->named());
    }

    public function testInsideAnOpenTransactionNothingIsWritten(): void
    {
        $connection = $this->rows->connection();
        $connection->beginTransaction();
        try {
            $this->reporter()->report(
                $this->defaultStore,
                [self::PREFIX . 'inside'],
                StorageKind::Cookie,
                Evidence::Server
            );
        } finally {
            $connection->rollBack();
        }

        self::assertSame(0, $this->rows->named());
    }

    #[Config(ObservationSettings::XML_PATH_CAP, '100')]
    public function testABrowserFloodStopsGrowingAtTheCapKeepsRotatingAndLeavesTheTwoDayAndServerRows(): void
    {
        $this->fillToTheCap(100);

        $flood = [];
        for ($index = 0; $index < 30; $index++) {
            $flood[] = self::PREFIX . 'flood_' . $index;
        }
        $this->reporter()->report($this->defaultStore, $flood, StorageKind::Cookie, Evidence::Browser);

        self::assertSame(100, $this->rows->waiting(), 'The inbox stops growing at the cap.');
        self::assertNotNull(
            $this->rows->row(StorageKind::Cookie, self::PREFIX . 'flood_29'),
            'After the cap is reached a new browser name still gets in.'
        );
        self::assertNull(
            $this->rows->row(StorageKind::Cookie, self::PREFIX . 'browser_0'),
            'Each new name took the place of the one-day row last seen longest ago.'
        );
        self::assertNull($this->rows->row(StorageKind::Cookie, self::PREFIX . 'browser_29'));
        self::assertNotNull($this->rows->row(StorageKind::Cookie, self::PREFIX . 'browser_30'));
        self::assertNotNull($this->rows->row(StorageKind::Cookie, self::PREFIX . 'two_days'));
        self::assertNotNull($this->rows->row(StorageKind::Cookie, self::PREFIX . 'server'));

        $this->reporter()->report(
            $this->defaultStore,
            [self::PREFIX . 'after'],
            StorageKind::Cookie,
            Evidence::Browser
        );

        self::assertNotNull($this->rows->row(StorageKind::Cookie, self::PREFIX . 'after'));
        self::assertNull($this->rows->row(StorageKind::Cookie, self::PREFIX . 'browser_30'), 'It keeps rotating.');
        self::assertNotNull($this->rows->row(StorageKind::Cookie, self::PREFIX . 'two_days'));
        self::assertNotNull($this->rows->row(StorageKind::Cookie, self::PREFIX . 'server'));
        self::assertSame(100, $this->rows->waiting());
    }

    #[Config(ObservationSettings::XML_PATH_CAP, '100')]
    public function testAServerNameStillGetsInWhenTheInboxIsFullOfBrowserNames(): void
    {
        $this->fillToTheCap(100);

        $name = self::PREFIX . 'server_new';
        $this->reporter()->report($this->defaultStore, [$name], StorageKind::Cookie, Evidence::Server);

        self::assertNotNull($this->rows->row(StorageKind::Cookie, $name));
        self::assertNull(
            $this->rows->row(StorageKind::Cookie, self::PREFIX . 'browser_0'),
            'The least-seen browser row last seen longest ago made room.'
        );
        self::assertSame(100, $this->rows->waiting());
    }

    #[Config(ObservationSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithTheSettingOffNothingIsStored(): void
    {
        $this->reporter()->report($this->defaultStore, [self::PREFIX . 'off'], StorageKind::Cookie, Evidence::Server);

        self::assertSame(0, $this->rows->named());
    }

    /**
     * The website's value is stored as the configuration page stores it, so the store's read inherits it from the
     * website: an in-memory value set for the website scope would not reach a read made for one of its stores
     */
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_website_with_store_group_and_store.php')]
    public function testWithTheSettingOffForOneWebsiteOnlyItsStoresStopReporting(): void
    {
        $websiteId = $this->websiteId('test');
        $writer = $this->writer();
        $writer->save(ObservationSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_WEBSITES, $websiteId);
        $this->reinitConfig();
        try {
            $this->reporter()->report(
                $this->storeId('fixture_second_store'),
                [self::PREFIX . 'other_website'],
                StorageKind::Cookie,
                Evidence::Server
            );
            $this->reporter()->report(
                $this->defaultStore,
                [self::PREFIX . 'main_website'],
                StorageKind::Cookie,
                Evidence::Server
            );
        } finally {
            $writer->delete(ObservationSettings::XML_PATH_ENABLED, ScopeInterface::SCOPE_WEBSITES, $websiteId);
            $this->reinitConfig();
        }

        self::assertNull($this->rows->row(StorageKind::Cookie, self::PREFIX . 'other_website'));
        self::assertNotNull($this->rows->row(StorageKind::Cookie, self::PREFIX . 'main_website'));
    }

    /**
     * Fill the inbox's waiting rows up to the cap with test rows seen before today
     *
     * One server row and one browser row seen on two days, both last seen long ago, then one-day browser rows
     * `browser_0`, `browser_1`, … last seen yesterday, in that order. The inbox must hold no waiting row of its
     * own: the cap rules would evict it.
     *
     * @param int $cap
     * @return void
     */
    private function fillToTheCap(int $cap): void
    {
        self::assertSame(0, $this->rows->waiting(), 'The sandbox holds waiting rows a full inbox would evict.');
        $longAgo = gmdate('Y-m-d', time() - 20 * 86400);
        $this->rows->insert(StorageKind::Cookie, self::PREFIX . 'server', [
            'evidence' => 'server',
            'first_seen_on' => $longAgo,
            'last_seen_on' => $longAgo,
        ]);
        $this->rows->insert(StorageKind::Cookie, self::PREFIX . 'two_days', [
            'days_seen' => 2,
            'first_seen_on' => $longAgo,
            'last_seen_on' => $longAgo,
        ]);
        $names = [];
        for ($index = 0; $index < $cap - 2; $index++) {
            $names[] = self::PREFIX . 'browser_' . $index;
        }
        $this->rows->insertWaiting($names, gmdate('Y-m-d', time() - 86400));
        self::assertSame($cap, $this->rows->waiting());
    }

    /**
     * The id of a website, by its code
     *
     * @param string $code
     * @return int
     */
    private function websiteId(string $code): int
    {
        $stores = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $stores);

        return (int) $stores->getWebsite($code)->getId();
    }

    private function writer(): WriterInterface
    {
        $writer = $this->objectManager->get(WriterInterface::class);
        self::assertInstanceOf(WriterInterface::class, $writer);

        return $writer;
    }

    /**
     * Reload the configuration from the database
     *
     * @return void
     */
    private function reinitConfig(): void
    {
        $config = $this->objectManager->get(ReinitableConfigInterface::class);
        self::assertInstanceOf(ReinitableConfigInterface::class, $config);
        $config->reinit();
    }

    /**
     * The id of a store view, by its code
     *
     * @param string $code
     * @return int
     */
    private function storeId(string $code): int
    {
        $stores = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $stores);

        return (int) $stores->getStore($code)->getId();
    }

    /**
     * A reporter as a new request builds it, its cached readers going through the recording cache
     *
     * @return ObservationReporter
     */
    private function reporter(): ObservationReporter
    {
        $reporter = $this->objectManager->create(ObservationReporter::class, [
            'declared' => $this->objectManager->create(DeclaredMatcher::class, ['cache' => $this->cache]),
            'knownNames' => $this->objectManager->create(KnownNames::class, ['cache' => $this->cache]),
        ]);
        self::assertInstanceOf(ObservationReporter::class, $reporter);

        return $reporter;
    }

    private function declare(string $pattern, StorageKind $kind = StorageKind::Cookie): void
    {
        $factory = $this->objectManager->get(TrackerFactoryInterface::class);
        self::assertInstanceOf(TrackerFactoryInterface::class, $factory);
        $id = $this->trackers()->save($factory->manual($pattern, $kind, 'statistics'))->getId();
        self::assertNotNull($id);
        $this->trackerIds[] = $id;
    }

    private function trackers(): TrackerRepositoryInterface
    {
        $trackers = $this->objectManager->get(TrackerRepositoryInterface::class);
        self::assertInstanceOf(TrackerRepositoryInterface::class, $trackers);

        return $trackers;
    }

    private function policyChange(): PolicyChangeInterface
    {
        $change = $this->objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);

        return $change;
    }

    private function flags(): FlagManager
    {
        $flags = $this->objectManager->get(FlagManager::class);
        self::assertInstanceOf(FlagManager::class, $flags);

        return $flags;
    }

    private function profiler(): \Zend_Db_Profiler
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $connection = $resource->getConnection();
        self::assertInstanceOf(\Zend_Db_Adapter_Abstract::class, $connection);

        return $connection->getProfiler();
    }
}
