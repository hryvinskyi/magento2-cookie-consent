<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting;

use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Model\Observation\SharePeriods;
use Hryvinskyi\CookieConsent\Model\Observation\SightingShare;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting\Fake\SightingRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting\Fake\VisitStatisticsFake;
use PHPUnit\Framework\TestCase;

/**
 * A period of sightings ends today (UTC) and takes its shares of the visits while they were counted throughout,
 * else of the sessions that reported; only the basis chosen is read
 */
class SharePeriodsTest extends TestCase
{
    /** 2026-11-15 00:30 UTC */
    private const NOW = 1794702600;

    public function testSevenDaysRunFromSixDaysAgoToToday(): void
    {
        $period = $this->periods(new VisitStatisticsFake(), new SightingRowsFake())->lastDays(7);

        self::assertSame(['2026-11-09', '2026-11-15'], [$period['from'], $period['to']]);
    }

    public function testOneDayIsToday(): void
    {
        $period = $this->periods(new VisitStatisticsFake(), new SightingRowsFake())->lastDays(1);

        self::assertSame(['2026-11-15', '2026-11-15'], [$period['from'], $period['to']]);
    }

    public function testWithVisitsCountedThroughoutTheWholeIsEveryVisitOfEveryDayAndKind(): void
    {
        $visits = new VisitStatisticsFake(true, [
            '2026-11-14' => ['asked' => 300, 'returning' => 200],
            '2026-11-15' => ['signal' => 50],
        ]);
        $rows = new SightingRowsFake();
        $rows->reportCount = 99;

        $period = $this->periods($visits, $rows)->lastDays(7);

        self::assertSame([ShareBasis::Visits, 550], [$period['basis'], $period['whole']]);
        self::assertSame([], $rows->queries, 'The reports are not read.');
        self::assertSame(['counted 2026-11-09 2026-11-15', 'perDay 2026-11-09 2026-11-15'], $visits->asked);
    }

    public function testWithoutVisitsCountedThroughoutTheWholeIsTheReportingSessions(): void
    {
        $visits = new VisitStatisticsFake(false, ['2026-11-15' => ['asked' => 300]]);
        $rows = new SightingRowsFake();
        $rows->reportCount = 120;

        $period = $this->periods($visits, $rows)->lastDays(7);

        self::assertSame([ShareBasis::Reports, 120], [$period['basis'], $period['whole']]);
        self::assertSame(['reports 2026-11-09 2026-11-15'], $rows->queries);
        self::assertSame(['counted 2026-11-09 2026-11-15'], $visits->asked, 'The visits are not read.');
    }

    public function testAPeriodOfNoDaysIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->periods(new VisitStatisticsFake(), new SightingRowsFake())->lastDays(0);
    }

    private function periods(VisitStatisticsFake $visits, SightingRowsFake $rows): SharePeriods
    {
        return new SharePeriods(new ClockFake(self::NOW), $visits, $rows, new SightingShare());
    }
}
