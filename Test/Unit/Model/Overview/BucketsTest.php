<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Overview;

use Hryvinskyi\CookieConsent\Model\Overview\DayBuckets;
use Hryvinskyi\CookieConsent\Model\Overview\PeriodDays;
use Hryvinskyi\CookieConsent\Model\Overview\WeekBuckets;
use PHPUnit\Framework\TestCase;

/**
 * The chart's buckets: a day each, or an ISO week each from Monday, cut to the period
 */
class BucketsTest extends TestCase
{
    public function testNinetyDaysOverTheTurnOfAYearAreCutIntoIsoWeeksWithPartialEnds(): void
    {
        $first = $this->day('2025-10-05');
        $last = $first + 89 * PeriodDays::SECONDS_PER_DAY;
        self::assertSame('2026-01-02', gmdate('Y-m-d', $last));

        $buckets = $this->readable((new WeekBuckets(new PeriodDays()))->split($first, $last));

        self::assertSame(['2025-10-05', '2025-10-05'], $buckets[0], 'a Sunday start is a week of one day');
        self::assertSame(['2025-10-06', '2025-10-12'], $buckets[1], 'then whole weeks from Monday');
        self::assertContains(['2025-12-29', '2026-01-02'], $buckets, 'the last week is cut at the period\'s end');
        self::assertNotContains(['2025-12-29', '2025-12-31'], $buckets, 'a week runs over the turn of the year');
        self::assertCount(14, $buckets);
        foreach (array_slice($buckets, 1) as [$from]) {
            self::assertSame('1', gmdate('N', $this->day($from)), $from . ' is a Monday');
        }
    }

    public function testTheWeeksCoverThePeriodWithoutGapOrOverlap(): void
    {
        $first = $this->day('2026-02-18');
        $last = $first + 89 * PeriodDays::SECONDS_PER_DAY;

        $buckets = (new WeekBuckets(new PeriodDays()))->split($first, $last);

        self::assertSame($first, $buckets[0][0]);
        self::assertSame($last, $buckets[count($buckets) - 1][1]);
        $count = count($buckets);
        for ($index = 1; $index < $count; $index++) {
            self::assertSame($buckets[$index - 1][1] + PeriodDays::SECONDS_PER_DAY, $buckets[$index][0]);
        }
    }

    public function testAPeriodThatStartsOnAMondayHasNoPartialFirstWeek(): void
    {
        $buckets = $this->readable(
            (new WeekBuckets(new PeriodDays()))->split($this->day('2026-11-02'), $this->day('2026-11-15'))
        );

        self::assertSame([['2026-11-02', '2026-11-08'], ['2026-11-09', '2026-11-15']], $buckets);
    }

    public function testEveryDayIsABucketOfItsOwn(): void
    {
        $buckets = $this->readable(
            (new DayBuckets(new PeriodDays()))->split($this->day('2026-11-09'), $this->day('2026-11-15'))
        );

        self::assertCount(7, $buckets);
        self::assertSame(['2026-11-09', '2026-11-09'], $buckets[0]);
        self::assertSame(['2026-11-15', '2026-11-15'], $buckets[6]);
    }

    public function testADayThatIsNotMidnightUtcIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new WeekBuckets(new PeriodDays()))->split($this->day('2026-11-09') + 3600, $this->day('2026-11-15'));
    }

    public function testAPeriodThatRunsBackwardsIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new DayBuckets(new PeriodDays()))->split($this->day('2026-11-15'), $this->day('2026-11-09'));
    }

    /**
     * 00:00 UTC of a day
     *
     * @param string $day
     * @return int
     */
    private function day(string $day): int
    {
        return (int) strtotime($day . 'T00:00:00Z');
    }

    /**
     * The buckets with their days written out
     *
     * @param list<array{0: int, 1: int}> $buckets
     * @return list<array{0: string, 1: string}>
     */
    private function readable(array $buckets): array
    {
        return array_map(
            static fn (array $bucket): array => [gmdate('Y-m-d', $bucket[0]), gmdate('Y-m-d', $bucket[1])],
            $buckets
        );
    }
}
