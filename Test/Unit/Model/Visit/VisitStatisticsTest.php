<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Visit;

use Hryvinskyi\CookieConsent\Model\Config\VisitSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Statistics\DayRange;
use Hryvinskyi\CookieConsent\Model\Visit\VisitStatistics;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake\MilestonesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake\VisitRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake\VisitSettingsFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * When counting started, whether it covered a range — at the day boundary — and the counts nested by day or by
 * store, each range checked before anything is read
 */
class VisitStatisticsTest extends TestCase
{
    /** 2026-11-10 00:00:00 UTC */
    private const MIDNIGHT = 1794268800;

    /**
     * @var VisitSettingsFake
     */
    private VisitSettingsFake $settings;

    /**
     * @var MilestonesFake
     */
    private MilestonesFake $milestones;

    /**
     * @var VisitRowsFake
     */
    private VisitRowsFake $rows;

    protected function setUp(): void
    {
        $this->settings = new VisitSettingsFake();
        $this->milestones = new MilestonesFake();
        $this->rows = new VisitRowsFake();
    }

    public function testCountingSinceIsTheMomentCountingWasSwitchedOn(): void
    {
        $this->milestones->moments[VisitSettingsInterface::COUNTING_SINCE] = self::MIDNIGHT + 60;

        self::assertSame(self::MIDNIGHT + 60, $this->statistics()->countingSince());
    }

    public function testCountingSinceIsNullWhileCountingIsOffWhateverTheMilestoneSays(): void
    {
        $this->settings->counting = false;
        $this->milestones->moments[VisitSettingsInterface::COUNTING_SINCE] = self::MIDNIGHT;

        self::assertNull($this->statistics()->countingSince());
        self::assertFalse($this->statistics()->isCountedThroughout('2026-11-10', '2026-11-12'));
    }

    public function testCountingOnWithoutAKnownStartCoversNoRange(): void
    {
        self::assertNull($this->statistics()->countingSince());
        self::assertFalse($this->statistics()->isCountedThroughout('2026-11-10', '2026-11-10'));
    }

    /**
     * @return array<string, array{int, bool}>
     */
    public static function starts(): array
    {
        return [
            'switched on at 23:59 the day before' => [self::MIDNIGHT - 60, true],
            'switched on at 00:00 of the first day' => [self::MIDNIGHT, true],
            'switched on at 00:01 of the first day' => [self::MIDNIGHT + 60, false],
            'switched on a week later' => [self::MIDNIGHT + 7 * 86400, false],
        ];
    }

    #[DataProvider('starts')]
    public function testARangeIsCountedThroughoutOnlyWhenCountingStartedByMidnightOfItsFirstDay(
        int $since,
        bool $throughout
    ): void {
        $this->milestones->moments[VisitSettingsInterface::COUNTING_SINCE] = $since;

        self::assertSame($throughout, $this->statistics()->isCountedThroughout('2026-11-10', '2026-11-20'));
    }

    public function testWhetherARangeIsCountedThroughoutChecksTheRangeFirst(): void
    {
        $this->milestones->moments[VisitSettingsInterface::COUNTING_SINCE] = self::MIDNIGHT;

        $this->expectException(\InvalidArgumentException::class);

        $this->statistics()->isCountedThroughout('2026-11-12', '2026-11-10');
    }

    public function testVisitsPerDayNestTheRowsByDayThenKind(): void
    {
        $this->rows->dayRows = [
            ['day' => '2026-11-10', 'kind' => 'asked', 'visits' => 30],
            ['day' => '2026-11-10', 'kind' => 'returning', 'visits' => 70],
            ['day' => '2026-11-12', 'kind' => 'signal', 'visits' => 10],
        ];

        self::assertSame(
            [
                '2026-11-10' => ['asked' => 30, 'returning' => 70],
                '2026-11-12' => ['signal' => 10],
            ],
            $this->statistics()->visitsPerDay('2026-11-10', '2026-11-12', 4)
        );
        self::assertSame([['2026-11-10', '2026-11-12', 4]], $this->rows->asked);
    }

    public function testVisitsPerStoreNestTheRowsByStoreThenKind(): void
    {
        $this->rows->storeRows = [
            ['store_id' => 1, 'kind' => 'asked', 'visits' => 30],
            ['store_id' => 1, 'kind' => 'returning', 'visits' => 70],
            ['store_id' => 4, 'kind' => 'signal', 'visits' => 10],
        ];

        self::assertSame(
            [1 => ['asked' => 30, 'returning' => 70], 4 => ['signal' => 10]],
            $this->statistics()->visitsPerStore('2026-11-10', '2026-11-12')
        );
    }

    public function testAnEmptyRangeAnswersNoDays(): void
    {
        self::assertSame([], $this->statistics()->visitsPerDay('2026-11-10', '2026-11-10'));
        self::assertSame([], $this->statistics()->visitsPerStore('2026-11-10', '2026-11-10'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function refusedRanges(): array
    {
        return [
            'backwards' => ['2026-11-12', '2026-11-10'],
            'more than 366 days' => ['2025-01-01', '2026-01-03'],
            'not a date' => ['2026-02-30', '2026-03-01'],
            'not a day' => ['2026-11', '2026-11-12'],
        ];
    }

    #[DataProvider('refusedRanges')]
    public function testARefusedRangeReadsNothing(string $from, string $to): void
    {
        foreach ([
            fn () => $this->statistics()->visitsPerDay($from, $to),
            fn () => $this->statistics()->visitsPerStore($from, $to),
        ] as $call) {
            try {
                $call();
                self::fail('The range was not refused.');
            } catch (\InvalidArgumentException) {
                self::assertSame([], $this->rows->asked);
            }
        }
    }

    public function testARangeOf366DaysIsAnswered(): void
    {
        self::assertSame([], $this->statistics()->visitsPerDay('2025-01-01', '2026-01-02'));
        self::assertCount(1, $this->rows->asked);
    }

    private function statistics(): VisitStatistics
    {
        return new VisitStatistics($this->settings, $this->milestones, new DayRange(), $this->rows);
    }
}
