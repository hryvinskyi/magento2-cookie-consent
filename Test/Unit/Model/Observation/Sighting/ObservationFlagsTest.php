<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting;

use Hryvinskyi\CookieConsent\Api\Data\FlaggedHostInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationFlags;
use Hryvinskyi\CookieConsent\Model\Observation\SharePeriods;
use Hryvinskyi\CookieConsent\Model\Observation\SightingShare;
use Hryvinskyi\CookieConsent\Model\Observation\SightingStates;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting\Fake\FlaggedHostFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting\Fake\SightingRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting\Fake\VisitStatisticsFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The waiting names set without consent, grouped by the host that set them: the worst flag, the widest seen name's
 * sightings and share, the names in order, and the hosts worst first
 */
class ObservationFlagsTest extends TestCase
{
    /** 2026-11-15 13:00 UTC */
    private const NOW = 1794747600;

    /**
     * @var SightingRowsFake
     */
    private SightingRowsFake $rows;

    /**
     * @var VisitStatisticsFake
     */
    private VisitStatisticsFake $visits;

    protected function setUp(): void
    {
        $this->rows = new SightingRowsFake();
        $this->rows->reportCount = 1000;
        $this->visits = new VisitStatisticsFake();
    }

    public function testNamesAreGroupedByTheirHostWithTheWorstFlagAndTheWidestSeenName(): void
    {
        $this->rows->flaggedRows = [
            SightingRowsFake::flagged('_recSession_1', 'static.recorder.example', 300, ['allowed', 'refused']),
            SightingRowsFake::flagged('_recUser_1', 'static.recorder.example', 310, ['before', '']),
            SightingRowsFake::flagged('_pins_unauth', 'ct.pins.example', 140, ['refused']),
        ];

        [$recorder, $pins] = $this->flags()->flaggedWaiting(7);

        $this->assertHost(
            'static.recorder.example',
            ['_recUser_1', '_recSession_1'],
            ObservationState::Before,
            310,
            $recorder
        );
        $this->assertHost('ct.pins.example', ['_pins_unauth'], ObservationState::Refused, 140, $pins);
    }

    public function testNamesSetByTheShopsOwnPagesAreListedUnderAnEmptyHost(): void
    {
        $this->rows->flaggedRows = [
            SightingRowsFake::flagged('wishlist_guest', '', 40, ['before']),
            SightingRowsFake::flagged('sizeguide_unit', '', 12, ['refused', 'allowed']),
        ];

        $hosts = $this->flags()->flaggedWaiting(7);

        self::assertCount(1, $hosts);
        $this->assertHost('', ['wishlist_guest', 'sizeguide_unit'], ObservationState::Before, 40, $hosts[0]);
    }

    public function testHostsComeWorstFlagFirstThenWidestSeenThenByName(): void
    {
        $this->rows->flaggedRows = [
            SightingRowsFake::flagged('a', 'refused-wide.example', 900, ['refused']),
            SightingRowsFake::flagged('b', 'before-narrow.example', 10, ['before']),
            SightingRowsFake::flagged('c', 'before-wide.example', 500, ['before']),
            SightingRowsFake::flagged('d', 'b-tie.example', 50, ['refused']),
            SightingRowsFake::flagged('e', 'a-tie.example', 50, ['refused']),
        ];

        $hosts = array_map(
            static fn (FlaggedHostInterface $host): string => $host->getHost(),
            $this->flags()->flaggedWaiting(7)
        );

        self::assertSame(
            ['before-wide.example', 'before-narrow.example', 'refused-wide.example', 'a-tie.example', 'b-tie.example'],
            $hosts
        );
    }

    public function testANameStoredForTwoStorageKindsIsListedOnceWithItsWiderCount(): void
    {
        $this->rows->flaggedRows = [
            SightingRowsFake::flagged('_track_id', 'tags.example', 20, ['before']),
            SightingRowsFake::flagged('_track_id', 'tags.example', 70, ['refused']),
            SightingRowsFake::flagged('_track_ses', 'tags.example', 70, ['before']),
        ];

        $host = $this->flags()->flaggedWaiting(7)[0] ?? null;

        self::assertNotNull($host);
        self::assertSame(['_track_id', '_track_ses'], $host->getNames(), 'A tie in sightings goes by the name.');
        self::assertSame(70, $host->getSightings());
    }

    public function testANameOnlySeenAllowedOrUnknownIsLeftOut(): void
    {
        $this->rows->flaggedRows = [
            SightingRowsFake::flagged('_ok', 'allowed.example', 500, ['allowed', '']),
            SightingRowsFake::flagged('_junk', 'junk.example', 500, ['granted']),
        ];

        self::assertSame([], $this->flags()->flaggedWaiting(7));
    }

    public function testTheShareIsOfTheReportingSessionsWhileVisitsWereNotCountedThroughout(): void
    {
        $this->rows->flaggedRows = [SightingRowsFake::flagged('_track_id', 'g.example', 250, ['before'])];

        $host = $this->flags()->flaggedWaiting(7)[0] ?? null;

        self::assertNotNull($host);
        self::assertSame([0.25, ShareBasis::Reports], [$host->getShare(), $host->getShareBasis()]);
    }

    public function testTheShareIsOfTheVisitsWhileTheyWereCountedThroughout(): void
    {
        $this->visits->counted = true;
        $this->visits->perDay = ['2026-11-15' => ['asked' => 400, 'returning' => 100]];
        $this->rows->flaggedRows = [SightingRowsFake::flagged('_track_id', 'g.example', 250, ['before'])];

        $host = $this->flags()->flaggedWaiting(7)[0] ?? null;

        self::assertNotNull($host);
        self::assertSame([0.5, ShareBasis::Visits], [$host->getShare(), $host->getShareBasis()]);
    }

    public function testThePeriodStartsTheDaysBeforeTodayAndIsReadOnce(): void
    {
        $this->flags()->flaggedWaiting(30);

        self::assertSame(['reports 2026-10-17 2026-11-15', 'flagged 2026-10-17'], $this->rows->queries);
    }

    /**
     * @return array<string, array{int}>
     */
    public static function outOfRange(): array
    {
        return ['no day' => [0], 'negative' => [-7], 'past the kept days' => [91]];
    }

    #[DataProvider('outOfRange')]
    public function testAPeriodOutsideOneToNinetyDaysIsRefused(int $days): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->flags()->flaggedWaiting($days);
    }

    public function testNinetyDaysAreAllowed(): void
    {
        self::assertSame([], $this->flags()->flaggedWaiting(90));
    }

    /**
     * @param string $host
     * @param list<string> $names
     * @param ObservationState $flag
     * @param int $sightings
     * @param FlaggedHostInterface|null $actual
     * @return void
     */
    private function assertHost(
        string $host,
        array $names,
        ObservationState $flag,
        int $sightings,
        ?FlaggedHostInterface $actual
    ): void {
        self::assertNotNull($actual);
        self::assertSame(
            [$host, $names, $flag, $sightings, $sightings / 1000],
            [$actual->getHost(), $actual->getNames(), $actual->getFlag(), $actual->getSightings(), $actual->getShare()]
        );
    }

    private function flags(): ObservationFlags
    {
        $shares = new SightingShare();

        return new ObservationFlags(
            new SharePeriods(new ClockFake(self::NOW), $this->visits, $this->rows, $shares),
            $this->rows,
            $shares,
            new FlaggedHostFactoryFake(),
            new SightingStates()
        );
    }
}
