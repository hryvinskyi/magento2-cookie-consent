<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Observation\DecisionStamp;
use Hryvinskyi\CookieConsent\Model\Observation\KnownNames;
use Hryvinskyi\CookieConsent\Model\Observation\Pruner;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentCacheFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ObservationSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ObservationTableFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting\Fake\SightingPruneRowsFake;
use PHPUnit\Framework\TestCase;

/**
 * What the inbox no longer needs goes; what a person or an undo may still need stays; day counts older than any
 * reader looks go, and so do pages not seen for the kept days
 */
class PrunerTest extends TestCase
{
    /**
     * @var ObservationTableFake
     */
    private ObservationTableFake $table;
    /**
     * @var ConsentCacheFake
     */
    private ConsentCacheFake $cache;

    /**
     * @var SightingPruneRowsFake
     */
    private SightingPruneRowsFake $sightings;

    protected function setUp(): void
    {
        $this->table = new ObservationTableFake();
        $this->cache = new ConsentCacheFake();
        $this->sightings = new SightingPruneRowsFake();
    }

    public function testDayCountsOlderThanNinetyDaysGoAndTheNinetiethDayStays(): void
    {
        $this->sightings->days = ['2026-08-14', '2026-08-15', '2026-11-13'];

        $this->pruner(30)->prune();

        self::assertSame(['2026-08-15', '2026-11-13'], $this->sightings->days);
    }

    public function testPageCountsNotSeenForTheKeptDaysGoAndTheKeptDayStays(): void
    {
        $this->sightings->pages = ['2026-10-13', '2026-10-14', '2026-11-01'];

        $this->pruner(30)->prune();

        self::assertSame(['2026-10-14', '2026-11-01'], $this->sightings->pages);
    }

    public function testDeletedCountsAreNotObservationsAndForgetNoKnownName(): void
    {
        $this->sightings->days = ['2025-01-01'];
        $this->sightings->pages = ['2025-01-01'];

        self::assertSame(0, $this->pruner(30)->prune());
        self::assertSame([], $this->cache->cleaned);
        self::assertSame([], $this->sightings->days);
        self::assertSame([], $this->sightings->pages);
    }

    public function testMoreDayCountsThanABatchAreDeletedInSeveralBatches(): void
    {
        $this->sightings->days = array_fill(0, Pruner::BATCH_SIZE + 1, '2026-01-01');

        $this->pruner(30)->prune();

        self::assertSame([], $this->sightings->days);
        self::assertSame(
            ['days before 2026-08-15', 'days before 2026-08-15', 'pages before 2026-10-14'],
            $this->sightings->batches
        );
    }

    public function testEachRowGoesOrStaysByItsStatusAndWhatItServes(): void
    {
        $this->table->trackers = [7 => false, 8 => true];
        $this->table->seed(StorageKind::Cookie, '_old', ['last_seen_on' => '2026-10-13']);
        $this->table->seed(StorageKind::Cookie, '_kept_to_the_day', ['last_seen_on' => '2026-10-14']);
        $this->table->seed(StorageKind::Cookie, '_ignored_old', [
            'status' => ObservationStatus::Ignored->value,
            'last_seen_on' => '2025-01-01',
        ]);
        $this->table->seed(StorageKind::Cookie, '_unreviewed', [
            'status' => ObservationStatus::Declared->value,
            'tracker_id' => 7,
            'last_seen_on' => '2025-01-01',
        ]);
        $this->table->seed(StorageKind::Cookie, '_reviewed', [
            'status' => ObservationStatus::Declared->value,
            'tracker_id' => 8,
        ]);
        $this->table->seed(StorageKind::Cookie, '_tracker_gone', [
            'status' => ObservationStatus::Declared->value,
            'tracker_id' => null,
        ]);

        $deleted = $this->pruner(30)->prune();

        self::assertSame(3, $deleted);
        self::assertSame(
            ['_kept_to_the_day', '_ignored_old', '_unreviewed'],
            array_values(array_map(static fn (array $row): string => $row['name'], $this->table->rows))
        );
        self::assertSame([[KnownNames::CACHE_TAG]], $this->cache->cleaned, 'The known names are forgotten.');
    }

    public function testADeclaredRowStaysForTheKeptDaysAfterItWasDecidedAndWhileItsTrackerIsNotReviewed(): void
    {
        $now = 1794571200;
        $this->table->trackers = [7 => true, 8 => true, 9 => false];
        $recent = $this->table->seed(StorageKind::Cookie, '_decided_recently', [
            'status' => ObservationStatus::Declared->value,
            'tracker_id' => 7,
        ]);
        $old = $this->table->seed(StorageKind::Cookie, '_decided_long_ago', [
            'status' => ObservationStatus::Declared->value,
            'tracker_id' => 8,
        ]);
        $automatic = $this->table->seed(StorageKind::Cookie, '_never_reviewed', [
            'status' => ObservationStatus::Declared->value,
            'tracker_id' => 9,
        ]);
        $this->table->stamps[$recent] = new DecisionStamp('admin', $now - 29 * 86400);
        $this->table->stamps[$old] = new DecisionStamp('admin', $now - 30 * 86400 - 1);
        $this->table->stamps[$automatic] = new DecisionStamp('', $now - 400 * 86400);

        self::assertSame(1, $this->pruner(30)->prune());
        self::assertSame(
            ['_decided_recently', '_never_reviewed'],
            array_values(array_map(static fn (array $row): string => $row['name'], $this->table->rows))
        );
    }

    public function testARunThatDeletesNothingForgetsNothing(): void
    {
        $this->table->seed(StorageKind::Cookie, '_fresh', ['last_seen_on' => '2026-11-13']);

        self::assertSame(0, $this->pruner(1)->prune());
        self::assertSame([], $this->cache->cleaned);
    }

    public function testMoreThanABatchIsDeletedInSeveralBatches(): void
    {
        for ($index = 0; $index < Pruner::BATCH_SIZE + 1; $index++) {
            $this->table->seed(StorageKind::Cookie, '_old_' . $index, ['last_seen_on' => '2026-01-01']);
        }

        self::assertSame(Pruner::BATCH_SIZE + 1, $this->pruner(30)->prune());
        self::assertSame([], $this->table->rows);
    }

    private function pruner(int $keepDays): Pruner
    {
        return new Pruner(
            $this->table,
            new ObservationSettingsFake(true, 1000, $keepDays),
            new ClockFake(1794571200),
            new KnownNames($this->table, $this->cache),
            $this->sightings
        );
    }
}
