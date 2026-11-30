<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Overview;

use Hryvinskyi\CookieConsent\Api\Data\ChoiceBasis;
use Hryvinskyi\CookieConsent\Model\Config\VisitSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Overview\CategoryShares;
use Hryvinskyi\CookieConsent\Model\Overview\ChoiceCounts;
use Hryvinskyi\CookieConsent\Model\Overview\ChoiceShares;
use Hryvinskyi\CookieConsent\Model\Overview\ChoiceSplits;
use Hryvinskyi\CookieConsent\Model\Overview\ConsentOverview;
use Hryvinskyi\CookieConsent\Model\Overview\DayBuckets;
use Hryvinskyi\CookieConsent\Model\Overview\PeriodDays;
use Hryvinskyi\CookieConsent\Model\Overview\WeekBuckets;
use Hryvinskyi\CookieConsent\Model\Statistics\ConsentStatistics;
use Hryvinskyi\CookieConsent\Model\Statistics\DayRange;
use Hryvinskyi\CookieConsent\Model\Visit\VisitStatistics;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontStoresFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Overview\Fake\CategoryOptionsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Overview\Fake\OverviewValuesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake\StatisticsRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake\MilestonesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake\VisitRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake\VisitSettingsFake;
use PHPUnit\Framework\TestCase;

/**
 * The choices of a period over the real statistics readers and arithmetic, on rows the test sets: the period, the
 * basis at the counting boundary, the split, the bars, the category shares and the per-store-view rows
 */
class ConsentOverviewTest extends TestCase
{
    /** 2026-11-15 13:00 UTC */
    private const NOW = 1794747600;

    /** 00:00 UTC of 2026-11-09, the first day of the 7 days ending on 2026-11-15 */
    private const FIRST_OF_SEVEN = 1794182400;

    /**
     * @var StatisticsRowsFake
     */
    private StatisticsRowsFake $statistics;

    /**
     * @var VisitRowsFake
     */
    private VisitRowsFake $visitRows;

    /**
     * @var MilestonesFake
     */
    private MilestonesFake $milestones;

    protected function setUp(): void
    {
        self::assertSame('2026-11-15', gmdate('Y-m-d', self::NOW));
        self::assertSame('2026-11-09 00:00:00', gmdate('Y-m-d H:i:s', self::FIRST_OF_SEVEN));

        $this->statistics = new StatisticsRowsFake(
            [
                ['day' => '2026-11-10', 'key' => 'accept_all', 'count' => 50],
                ['day' => '2026-11-10', 'key' => 'custom', 'count' => 10],
                ['day' => '2026-11-10', 'key' => 'reject_all', 'count' => 20],
                ['day' => '2026-11-10', 'key' => 'gpc', 'count' => 25],
                ['day' => '2026-11-10', 'key' => 'withdraw', 'count' => 7],
                ['day' => '2026-11-14', 'key' => 'accept_all', 'count' => 10],
            ],
            [
                ['day' => '2026-11-10', 'key' => 'necessary', 'count' => 105],
                ['day' => '2026-11-10', 'key' => 'statistics', 'count' => 60],
                ['day' => '2026-11-14', 'key' => 'statistics', 'count' => 10],
                ['day' => '2026-11-14', 'key' => 'marketing', 'count' => 9],
            ],
            [
                ['store_id' => 1, 'key' => 'accept_all', 'count' => 40],
                ['store_id' => 1, 'key' => 'reject_all', 'count' => 20],
                ['store_id' => 2, 'key' => 'accept_all', 'count' => 20],
                ['store_id' => 2, 'key' => 'custom', 'count' => 10],
                ['store_id' => 2, 'key' => 'gpc', 'count' => 25],
                ['store_id' => 99, 'key' => 'accept_all', 'count' => 3],
            ]
        );
        $this->visitRows = new VisitRowsFake(
            [
                ['day' => '2026-11-10', 'kind' => 'asked', 'visits' => 100],
                ['day' => '2026-11-10', 'kind' => 'returning', 'visits' => 300],
                ['day' => '2026-11-14', 'kind' => 'asked', 'visits' => 30],
            ],
            [
                ['store_id' => 1, 'kind' => 'asked', 'visits' => 80],
                ['store_id' => 2, 'kind' => 'asked', 'visits' => 50],
            ]
        );
        $this->milestones = new MilestonesFake();
    }

    public function testVisitsCountedSinceTheFirstDayBeganMakeTheVisitsTheBasis(): void
    {
        $this->milestones->moments[VisitSettingsInterface::COUNTING_SINCE] = self::FIRST_OF_SEVEN;

        $overview = $this->overview()->choices(7);

        self::assertSame(ChoiceBasis::Visits, $overview->getBasis());
        self::assertSame(self::FIRST_OF_SEVEN, $overview->getCountingSince());
        self::assertSame('2026-11-09', $overview->getFrom());
        self::assertSame('2026-11-15', $overview->getTo());
    }

    public function testVisitsCountedFromASecondAfterTheFirstDayBeganMakeTheDecisionsTheBasis(): void
    {
        $this->milestones->moments[VisitSettingsInterface::COUNTING_SINCE] = self::FIRST_OF_SEVEN + 1;

        $overview = $this->overview()->choices(7);

        self::assertSame(ChoiceBasis::Decisions, $overview->getBasis());
        self::assertSame(self::FIRST_OF_SEVEN + 1, $overview->getCountingSince());
    }

    public function testOnTheVisitsBasisTheSplitIsOfTheAskedVisitsAndLeavesWithdrawalsOut(): void
    {
        $this->milestones->moments[VisitSettingsInterface::COUNTING_SINCE] = self::FIRST_OF_SEVEN;

        $split = $this->overview()->choices(7)->getSplit();

        self::assertSame(130, $split->getTotal());
        self::assertSame([60, 10, 20, 40], [
            $split->getAcceptAll(),
            $split->getCustom(),
            $split->getRejectAll(),
            $split->getNoChoice(),
        ]);
        self::assertSame(100, $split->getAcceptAllShare() + $split->getCustomShare() + $split->getRejectAllShare()
            + $split->getNoChoiceShare());
        self::assertSame(25, $split->getPrivacySignal());
        self::assertSame(16, $split->getPrivacySignalShare(), '25 of 130 asked and 25 signal');
    }

    public function testOnTheDecisionsBasisTheSplitIsOfTheThreeChoicesWithNoNoChoice(): void
    {
        $overview = $this->overview()->choices(7);
        $split = $overview->getSplit();

        self::assertSame(ChoiceBasis::Decisions, $overview->getBasis());
        self::assertNull($overview->getCountingSince());
        self::assertSame(90, $split->getTotal());
        self::assertSame(0, $split->getNoChoice());
        self::assertSame(0, $split->getNoChoiceShare());
        self::assertTrue($overview->hasNumbers());
    }

    public function testSevenDaysAreSevenBarsEachOnTheOverviewsBasis(): void
    {
        $this->milestones->moments[VisitSettingsInterface::COUNTING_SINCE] = self::FIRST_OF_SEVEN;

        $buckets = $this->overview()->choices(7)->getBuckets();

        self::assertCount(7, $buckets);
        self::assertSame('2026-11-09', $buckets[0]->getDay());
        self::assertSame('2026-11-15', $buckets[6]->getLastDay());
        self::assertFalse($buckets[0]->getSplit()->hasNumbers());
        $tenth = $buckets[1]->getSplit();
        self::assertSame([100, 50, 10, 20, 20], [
            $tenth->getTotal(),
            $tenth->getAcceptAll(),
            $tenth->getCustom(),
            $tenth->getRejectAll(),
            $tenth->getNoChoice(),
        ]);
        self::assertSame(ChoiceBasis::Visits, $tenth->getBasis());
        self::assertSame([30, 10, 20], [
            $buckets[5]->getSplit()->getTotal(),
            $buckets[5]->getSplit()->getAcceptAll(),
            $buckets[5]->getSplit()->getNoChoice(),
        ]);
    }

    public function testNinetyDaysAreBarsOfIsoWeeksAndThirtyDaysBarsOfDays(): void
    {
        $overview = $this->overview();

        $weeks = $overview->choices(90)->getBuckets();
        self::assertSame('2026-08-18', $weeks[0]->getDay());
        self::assertSame('2026-08-23', $weeks[0]->getLastDay(), 'the first week is cut to the period');
        self::assertSame('2026-11-09', $weeks[count($weeks) - 1]->getDay());
        self::assertSame('2026-11-15', $weeks[count($weeks) - 1]->getLastDay());
        self::assertCount(30, $overview->choices(30)->getBuckets());
    }

    public function testEachActiveOptionalCategoryHasItsShareOfTheDecisionsWithAChoice(): void
    {
        $overview = $this->overview()->choices(7);

        self::assertSame(90, $overview->getCategoryBase());
        $shares = $overview->getCategoryShares();
        self::assertSame(
            [['statistics', 'Statistics', 70, 78], ['marketing', 'marketing', 9, 10]],
            array_map(
                static fn ($share): array => [
                    $share->getCode(),
                    $share->getName(),
                    $share->getGranted(),
                    $share->getShare(),
                ],
                $shares
            ),
            'the essential and the inactive categories are left out; a category without an option is named by code'
        );
    }

    public function testEveryStoreViewWithNumbersHasARowFromOneGroupedRead(): void
    {
        $this->milestones->moments[VisitSettingsInterface::COUNTING_SINCE] = self::FIRST_OF_SEVEN;

        $rows = $this->overview()->choices(7)->getStoreRows();

        self::assertSame([1, 2], array_map(static fn ($row): int => $row->getStoreId(), $rows));
        self::assertSame([80, 40, 0, 20, 20], [
            $rows[0]->getSplit()->getTotal(),
            $rows[0]->getSplit()->getAcceptAll(),
            $rows[0]->getSplit()->getCustom(),
            $rows[0]->getSplit()->getRejectAll(),
            $rows[0]->getSplit()->getNoChoice(),
        ]);
        self::assertSame(25, $rows[1]->getSplit()->getPrivacySignal());
        self::assertSame(
            [['decisionsPerStore', '2026-11-09', '2026-11-15', null]],
            array_values(array_filter(
                $this->statistics->reads,
                static fn (array $read): bool => $read[0] === 'decisionsPerStore'
            ))
        );
    }

    public function testOneStoreViewHasNoPerStoreRowsAndReadsItsOwnNumbers(): void
    {
        $overview = $this->overview()->choices(7, 2);

        self::assertSame(2, $overview->getStoreId());
        self::assertSame([], $overview->getStoreRows());
        self::assertContains(['decisions', '2026-11-09', '2026-11-15', 2], $this->statistics->reads);
        self::assertNotContains(
            'decisionsPerStore',
            array_map(static fn (array $read): string => $read[0], $this->statistics->reads)
        );
    }

    public function testAnotherLengthOfPeriodIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->overview()->choices(14);
    }

    public function testAStoreViewWithoutAStorefrontIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->overview()->choices(7, 99);
    }

    /**
     * The overview on the test's rows, at the test's moment
     *
     * @return ConsentOverview
     */
    private function overview(): ConsentOverview
    {
        $values = new OverviewValuesFake();
        $shares = new ChoiceShares();
        $range = new DayRange();
        $visits = new VisitStatistics(new VisitSettingsFake(), $this->milestones, $range, $this->visitRows);
        $categories = new CategoryRepositoryFake([
            new CategoryFake('necessary', true, true, 0),
            new CategoryFake('statistics', false, true, 10),
            new CategoryFake('preferences', false, false, 20),
            new CategoryFake('marketing', false, true, 30),
        ]);

        return new ConsentOverview(
            new ClockFake(self::NOW),
            new StorefrontStoresFake([1, 2]),
            $visits,
            new ChoiceCounts(new ConsentStatistics($this->statistics), $visits, $this->statistics),
            new ChoiceSplits($shares, $values),
            new CategoryShares(
                $categories,
                new CategoryOptionsFake(['necessary' => 'Necessary', 'statistics' => 'Statistics']),
                $shares,
                $values
            ),
            $values,
            [
                7 => new DayBuckets(new PeriodDays()),
                30 => new DayBuckets(new PeriodDays()),
                90 => new WeekBuckets(new PeriodDays()),
            ]
        );
    }
}
