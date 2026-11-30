<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Overview;

use Hryvinskyi\CookieConsent\Api\ConsentOverviewInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryShareInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceBasis;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceOverviewInterface;
use Hryvinskyi\CookieConsent\Api\Data\VisitKind;
use Hryvinskyi\CookieConsent\Model\Config\VisitSettings;
use Hryvinskyi\CookieConsent\Model\Config\VisitSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Milestone\MilestonesInterface;
use Hryvinskyi\CookieConsent\Model\Overview\ConsentOverview;
use Hryvinskyi\CookieConsent\Model\ResourceModel\StatTables;
use Hryvinskyi\CookieConsent\Model\Statistics\Aggregator;
use Hryvinskyi\CookieConsent\Model\Statistics\AggregatorInterface;
use Hryvinskyi\CookieConsent\Model\Visit\VisitLedgerInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture\FixedClock;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture\FreeLock;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture\StatisticsTables;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\Pdo\Mysql;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The choices of a period through the real container over the real statistics, visit and record tables: the split,
 * the bars, the per-store-view rows and the category shares on both bases, the per-store-view rows read by one
 * grouped query per table, and a test-mode record that changes no figure
 *
 * The rows lie in May 2001, a month no real decision or visit was counted in, under the default store view and under
 * a store id no store view has; the clock is set to that week. Rows, milestones and the setting are written inside
 * the test's isolating transaction, which takes them back; the setting is deleted again and the configuration
 * reloaded after every test, so no later test reads it.
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class ConsentOverviewTest extends TestCase
{
    /** 2001-05-13 15:00 UTC, a Sunday: the last day of the seeded week */
    private const NOW = 989766000;

    /** 2001-05-01 00:00 UTC, when visits are counted from in the tests that count them */
    private const COUNTING_SINCE = 988675200;

    /** 2001-05-08 12:00 UTC */
    private const RECORDED_AT = 989323200;

    private const STORE = 1;

    /** A store id no store view has: its numbers are counted, and it gets no row of its own */
    private const NO_STOREFRONT = 64301;

    /**
     * @var StatisticsTables
     */
    private StatisticsTables $tables;

    protected function setUp(): void
    {
        $this->tables = self::service(StatisticsTables::class);
        foreach ([
            ['2001-05-08', self::STORE, 'accept_all', 6],
            ['2001-05-08', self::STORE, 'custom', 2],
            ['2001-05-08', self::STORE, 'reject_all', 2],
            ['2001-05-08', self::STORE, 'gpc', 3],
            ['2001-05-08', self::STORE, 'withdraw', 4],
            ['2001-05-08', self::NO_STOREFRONT, 'accept_all', 5],
            ['2001-05-12', self::STORE, 'accept_all', 4],
        ] as [$day, $storeId, $method, $count]) {
            $this->tables->insertStat(StatTables::DECISION_TABLE, $day, $storeId, $method, $count);
        }
        foreach ([
            ['2001-05-08', 'necessary', 13],
            ['2001-05-08', 'statistics', 8],
            ['2001-05-08', 'marketing', 6],
            ['2001-05-12', 'statistics', 4],
        ] as [$day, $code, $count]) {
            $this->tables->insertStat(StatTables::GRANT_TABLE, $day, self::STORE, $code, $count);
        }
        $visits = self::service(VisitLedgerInterface::class);
        $visits->add('2001-05-08', self::STORE, VisitKind::Asked, 20);
        $visits->add('2001-05-08', self::STORE, VisitKind::Returning, 50);
        $visits->add('2001-05-12', self::STORE, VisitKind::Asked, 10);
    }

    protected function tearDown(): void
    {
        self::service(WriterInterface::class)->delete(VisitSettings::XML_PATH_COUNT_VISITS);
        self::service(ReinitableConfigInterface::class)->reinit();
    }

    public function testTheContainerAnswersThePublishedReadWithTheOverview(): void
    {
        self::assertInstanceOf(ConsentOverview::class, self::service(ConsentOverviewInterface::class));
    }

    public function testCountedVisitsMakeEveryFigureOneOfTheAskedVisits(): void
    {
        $this->countVisits();

        $overview = $this->overview()->choices(7);
        $split = $overview->getSplit();

        self::assertSame(ChoiceBasis::Visits, $overview->getBasis());
        self::assertSame(['2001-05-07', '2001-05-13'], [$overview->getFrom(), $overview->getTo()]);
        self::assertSame(self::COUNTING_SINCE, $overview->getCountingSince());
        self::assertSame([30, 15, 2, 2, 11], [
            $split->getTotal(),
            $split->getAcceptAll(),
            $split->getCustom(),
            $split->getRejectAll(),
            $split->getNoChoice(),
        ], 'withdrawals are left out; the store id without a storefront still counts in the whole');
        self::assertSame([3, 9], [$split->getPrivacySignal(), $split->getPrivacySignalShare()]);
        self::assertSame(
            100,
            $split->getAcceptAllShare() + $split->getCustomShare() + $split->getRejectAllShare()
                + $split->getNoChoiceShare()
        );

        $buckets = $overview->getBuckets();
        self::assertCount(7, $buckets);
        self::assertSame('2001-05-08', $buckets[1]->getDay());
        self::assertSame([20, 11, 2, 2, 5], [
            $buckets[1]->getSplit()->getTotal(),
            $buckets[1]->getSplit()->getAcceptAll(),
            $buckets[1]->getSplit()->getCustom(),
            $buckets[1]->getSplit()->getRejectAll(),
            $buckets[1]->getSplit()->getNoChoice(),
        ]);

        $rows = $overview->getStoreRows();
        self::assertSame([self::STORE], array_map(static fn ($row): int => $row->getStoreId(), $rows));
        self::assertSame([30, 10, 16, 3], [
            $rows[0]->getSplit()->getTotal(),
            $rows[0]->getSplit()->getAcceptAll(),
            $rows[0]->getSplit()->getNoChoice(),
            $rows[0]->getSplit()->getPrivacySignal(),
        ]);
    }

    public function testWithoutCountedVisitsOneStoreViewIsCountedOnItsDecisions(): void
    {
        $overview = $this->overview()->choices(7, self::STORE);
        $split = $overview->getSplit();

        self::assertSame(ChoiceBasis::Decisions, $overview->getBasis());
        self::assertNull($overview->getCountingSince());
        self::assertSame([14, 10, 2, 2, 0], [
            $split->getTotal(),
            $split->getAcceptAll(),
            $split->getCustom(),
            $split->getRejectAll(),
            $split->getNoChoice(),
        ]);
        self::assertSame(18, $split->getPrivacySignalShare(), '3 of 14 choices and 3 signal decisions');
        self::assertSame([], $overview->getStoreRows());
    }

    public function testTheCategorySharesAreOfTheDecisionsWithAChoiceAndLeaveTheEssentialOneOut(): void
    {
        $overview = $this->overview()->choices(7, self::STORE);
        $shares = [];
        foreach ($overview->getCategoryShares() as $share) {
            $shares[$share->getCode()] = $share;
        }

        self::assertSame(14, $overview->getCategoryBase());
        self::assertArrayNotHasKey('necessary', $shares);
        self::assertSame([12, 86], $this->granted($shares['statistics'] ?? null));
        self::assertSame([6, 43], $this->granted($shares['marketing'] ?? null));
        self::assertNotSame('', ($shares['statistics'] ?? null)?->getName());
    }

    public function testNinetyDaysAreCutIntoIsoWeeks(): void
    {
        $buckets = $this->overview()->choices(90)->getBuckets();
        $last = $buckets[count($buckets) - 1];

        self::assertSame(['2001-02-13', '2001-02-18'], [$buckets[0]->getDay(), $buckets[0]->getLastDay()]);
        self::assertSame(['2001-05-07', '2001-05-13'], [$last->getDay(), $last->getLastDay()]);
        self::assertSame(19, $last->getSplit()->getTotal());
    }

    public function testThePerStoreViewRowsComeFromOneGroupedQueryWhateverTheNumberOfStoreViews(): void
    {
        $this->countVisits();
        $before = $this->decisionQueries(fn (): ChoiceOverviewInterface => $this->overview()->choices(7));
        foreach ([64302, 64303, 64304] as $storeId) {
            $this->tables->insertStat(StatTables::DECISION_TABLE, '2001-05-09', $storeId, 'custom', 1);
        }

        $after = $this->decisionQueries(fn (): ChoiceOverviewInterface => $this->overview()->choices(7));

        self::assertSame(2, $before['all'], 'one read per day, one per store view');
        self::assertSame(1, $before['per_store']);
        self::assertSame($before, $after);
    }

    public function testATestModeRecordChangesNoFigure(): void
    {
        $this->tables->setWatermark($this->tables->maxRecordId());
        $this->tables->insertRecord(self::STORE, self::RECORDED_AT, 'reject_all', 'necessary', true);
        $this->tables->insertRecord(self::STORE, self::RECORDED_AT + 10, 'accept_all', 'necessary-statistics');

        $this->aggregator()->aggregate();
        $split = $this->overview()->choices(7, self::STORE)->getSplit();

        self::assertSame(11, $split->getAcceptAll(), 'the ordinary record is counted');
        self::assertSame(2, $split->getRejectAll(), 'the test record is not');
    }

    public function testAWithdrawalOrAPrivacySignalMovesNoCategoryShare(): void
    {
        $this->tables->setWatermark($this->tables->maxRecordId());
        $this->tables->insertRecord(self::STORE, self::RECORDED_AT, 'withdraw', 'necessary-statistics-marketing');
        $this->tables->insertRecord(self::STORE, self::RECORDED_AT + 10, 'gpc', 'necessary-statistics');

        $this->aggregator()->aggregate();
        $overview = $this->overview()->choices(7, self::STORE);
        $shares = [];
        foreach ($overview->getCategoryShares() as $share) {
            $shares[$share->getCode()] = $share;
        }

        self::assertSame(14, $overview->getCategoryBase());
        self::assertSame([12, 86], $this->granted($shares['statistics'] ?? null));
        self::assertSame([6, 43], $this->granted($shares['marketing'] ?? null));
        self::assertSame(4, $overview->getSplit()->getPrivacySignal(), 'the signal decision itself is counted');
    }

    /**
     * Switch visit counting on, with its moment before the period
     *
     * @return void
     */
    private function countVisits(): void
    {
        self::service(WriterInterface::class)->save(VisitSettings::XML_PATH_COUNT_VISITS, '1');
        self::service(ReinitableConfigInterface::class)->reinit();
        self::service(MilestonesInterface::class)->record(VisitSettingsInterface::COUNTING_SINCE, self::COUNTING_SINCE);
    }

    /**
     * The overview the container builds, on the test's clock
     *
     * @return ConsentOverviewInterface
     */
    private function overview(): ConsentOverviewInterface
    {
        $overview = Bootstrap::getObjectManager()->create(
            ConsentOverview::class,
            ['clock' => new FixedClock(self::NOW)]
        );
        self::assertInstanceOf(ConsentOverviewInterface::class, $overview);

        return $overview;
    }

    /**
     * The aggregator the container builds, on the present clock and a lock every run gets
     *
     * @return AggregatorInterface
     */
    private function aggregator(): AggregatorInterface
    {
        $aggregator = Bootstrap::getObjectManager()->create(Aggregator::class, [
            'clock' => new FixedClock(time()),
            'lock' => new FreeLock(),
        ]);
        self::assertInstanceOf(AggregatorInterface::class, $aggregator);

        return $aggregator;
    }

    /**
     * The queries a read sends to the decision statistics: all of them, and those grouped by store view
     *
     * @param callable(): ChoiceOverviewInterface $read
     * @return array{all: int, per_store: int}
     */
    private function decisionQueries(callable $read): array
    {
        $connection = self::service(ResourceConnection::class)->getConnection();
        self::assertInstanceOf(Mysql::class, $connection);
        $profiler = $connection->getProfiler();
        $table = self::service(ResourceConnection::class)->getTableName(StatTables::DECISION_TABLE);
        $profiler->clear();
        $profiler->setEnabled(true);
        try {
            $read();
            $profiles = $profiler->getQueryProfiles(null, true);
        } finally {
            $profiler->setEnabled(false);
            $profiler->clear();
        }

        $counts = ['all' => 0, 'per_store' => 0];
        foreach (is_array($profiles) ? $profiles : [] as $profile) {
            if (!$profile instanceof \Zend_Db_Profiler_Query) {
                continue;
            }
            $query = (string) $profile->getQuery();
            if (!str_contains($query, $table)) {
                continue;
            }
            $counts['all']++;
            if (preg_match('/GROUP BY\s+`?store_id`?/i', $query) === 1) {
                $counts['per_store']++;
            }
        }

        return $counts;
    }

    /**
     * A share's granted decisions and percent
     *
     * @param CategoryShareInterface|null $share
     * @return list<int>
     */
    private function granted(?CategoryShareInterface $share): array
    {
        self::assertNotNull($share);

        return [$share->getGranted(), $share->getShare()];
    }

    /**
     * A shared instance from the container, of the class asked for
     *
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private static function service(string $class): object
    {
        $service = Bootstrap::getObjectManager()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
