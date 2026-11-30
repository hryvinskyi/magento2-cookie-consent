<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics;

use Hryvinskyi\CookieConsent\Model\Statistics\DayRange;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A day is a calendar date written YYYY-MM-DD and starts at 00:00 UTC; a range runs forward over at most 366 days
 */
class DayRangeTest extends TestCase
{
    public function testADayStartsAtMidnightUtc(): void
    {
        self::assertSame(1794268800, (new DayRange())->start('2026-11-10'));
        self::assertSame(1709164800, (new DayRange())->start('2024-02-29'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function notDays(): array
    {
        return [
            'no such date' => ['2026-02-29'],
            'a month' => ['2026-11'],
            'a time' => ['2026-11-10 00:00:00'],
            'a trailing line' => ["2026-11-10\n"],
            'short digits' => ['2026-1-10'],
        ];
    }

    #[DataProvider('notDays')]
    public function testAnythingButADateIsRefused(string $day): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new DayRange())->start($day);
    }

    public function testOneDayAndThreeHundredSixtySixDaysAreRanges(): void
    {
        $range = new DayRange();

        $range->check('2026-11-10', '2026-11-10');
        $range->check('2025-01-01', '2026-01-02');

        self::assertSame(1794268800, $range->start('2026-11-10'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function refused(): array
    {
        return [
            'backwards' => ['2026-11-11', '2026-11-10'],
            'more than 366 days' => ['2025-01-01', '2026-01-03'],
            'a first day that is no date' => ['2026-02-30', '2026-03-01'],
        ];
    }

    #[DataProvider('refused')]
    public function testARangeThatRunsBackwardsSpansTooManyDaysOrIsNoRangeIsRefused(string $from, string $to): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new DayRange())->check($from, $to);
    }
}
