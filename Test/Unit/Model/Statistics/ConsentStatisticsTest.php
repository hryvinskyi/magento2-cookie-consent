<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics;

use Hryvinskyi\CookieConsent\Model\Statistics\ConsentStatistics;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake\StatisticsRowsFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The statistics answer day by day, for one store or all, and a range is checked before anything is read
 */
class ConsentStatisticsTest extends TestCase
{
    public function testDecisionsAreNestedByDayThenMethod(): void
    {
        $rows = new StatisticsRowsFake([
            ['day' => '2026-11-12', 'key' => 'accept_all', 'count' => 4],
            ['day' => '2026-11-12', 'key' => 'reject_all', 'count' => 1],
            ['day' => '2026-11-13', 'key' => 'custom', 'count' => 2],
        ]);

        self::assertSame(
            ['2026-11-12' => ['accept_all' => 4, 'reject_all' => 1], '2026-11-13' => ['custom' => 2]],
            (new ConsentStatistics($rows))->decisionsPerDay('2026-11-01', '2026-11-30', 3)
        );
        self::assertSame([['decisions', '2026-11-01', '2026-11-30', 3]], $rows->reads);
    }

    public function testGrantsAreNestedByDayThenCategoryAndEveryStoreIsAskedForWithoutOne(): void
    {
        $rows = new StatisticsRowsFake([], [
            ['day' => '2026-11-12', 'key' => 'necessary', 'count' => 5],
            ['day' => '2026-11-12', 'key' => 'statistics', 'count' => 3],
        ]);

        self::assertSame(
            ['2026-11-12' => ['necessary' => 5, 'statistics' => 3]],
            (new ConsentStatistics($rows))->grantsPerDay('2026-11-12', '2026-11-12')
        );
        self::assertSame([['grants', '2026-11-12', '2026-11-12', null]], $rows->reads);
    }

    public function testARangeWithoutDecisionsAnswersNothing(): void
    {
        $statistics = new ConsentStatistics(new StatisticsRowsFake());

        self::assertSame([], $statistics->decisionsPerDay('2001-01-01', '2001-01-31'));
        self::assertSame([], $statistics->grantsPerDay('2001-01-01', '2001-01-31'));
    }

    public function testARangeOf366DaysIsAllowed(): void
    {
        $rows = new StatisticsRowsFake();

        (new ConsentStatistics($rows))->decisionsPerDay('2024-01-01', '2025-01-01');

        self::assertCount(1, $rows->reads);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function refusedRanges(): array
    {
        return [
            'one day more than 366 apart' => ['2024-01-01', '2025-01-02'],
            'years apart' => ['2020-01-01', '2026-01-01'],
            'backwards' => ['2026-11-13', '2026-11-12'],
            'not a date' => ['2026-02-30', '2026-03-01'],
            'no leading zero' => ['2026-1-01', '2026-01-02'],
            'with a time' => ['2026-01-01 00:00:00', '2026-01-02'],
            'trailing space' => ['2026-01-01', '2026-01-02 '],
            'trailing line break' => ['2026-01-01', "2026-01-02\n"],
            'no separators' => ['20260101', '2026-01-02'],
            'empty' => ['', '2026-01-02'],
            'year zero' => ['0000-01-01', '0000-01-02'],
        ];
    }

    #[DataProvider('refusedRanges')]
    public function testARefusedRangeReadsNothing(string $from, string $to): void
    {
        $rows = new StatisticsRowsFake();
        $statistics = new ConsentStatistics($rows);

        foreach (['decisionsPerDay', 'grantsPerDay'] as $method) {
            try {
                $statistics->{$method}($from, $to);
                self::fail(sprintf('%s accepted %s to %s.', $method, $from, $to));
            } catch (\InvalidArgumentException) {
                self::assertSame([], $rows->reads);
            }
        }
    }
}
