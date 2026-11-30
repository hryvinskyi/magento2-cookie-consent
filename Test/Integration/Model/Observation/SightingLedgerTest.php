<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\SightingPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Observation\SightingCountsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\SightingPruneRowsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\SightingRowsInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\SightingTableRows;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The sighting counters through the real container over the real tables: day counts that add up per day, store view
 * and state for waiting names only, pages capped per name, the sessions that report, the reads the inbox makes, the
 * deletes a pruning run makes, and the counts that go with a deleted observation
 *
 * Every observation a test stores carries the inbox fixture's prefix and the counts lie in 2001, under store ids no
 * store has (the counters have no foreign key to the store); the isolating transaction takes everything back.
 */
#[DbIsolation(true)]
class SightingLedgerTest extends TestCase
{
    private const PREFIX = ObservationTableRows::PREFIX . 'sighting_';
    private const STORE = 9201;
    private const OTHER_STORE = 9202;
    private const DAY = '2001-03-05';
    private const KEPT_DAY = '2001-03-01|' . self::STORE . '|before';

    /**
     * @var ObservationTableRows
     */
    private ObservationTableRows $observations;

    /**
     * @var SightingTableRows
     */
    private SightingTableRows $sightings;

    protected function setUp(): void
    {
        $this->observations = self::service(ObservationTableRows::class);
        $this->sightings = self::service(SightingTableRows::class);
    }

    public function testAWaitingNameAddsTheWeightToItsDayStoreAndStateCountAndTheCountsAddUp(): void
    {
        $id = $this->observations->insert(StorageKind::Cookie, self::PREFIX . 'track');
        $counts = self::service(SightingCountsInterface::class);
        $name = [self::PREFIX . 'track'];

        $counts->addDays(StorageKind::Cookie, $name, self::DAY, self::STORE, ObservationState::Before, 10);
        $counts->addDays(StorageKind::Cookie, $name, self::DAY, self::STORE, ObservationState::Before, 10);
        $counts->addDays(StorageKind::Cookie, $name, self::DAY, self::STORE, ObservationState::Refused, 4);
        $counts->addDays(StorageKind::Cookie, $name, self::DAY, self::OTHER_STORE, ObservationState::Unknown, 1);

        self::assertSame(
            [
                self::DAY . '|' . self::STORE . '|before' => 20,
                self::DAY . '|' . self::STORE . '|refused' => 4,
                self::DAY . '|' . self::OTHER_STORE . '|' => 1,
            ],
            $this->sightings->days($id)
        );
    }

    public function testADeclaredAnIgnoredAnUnstoredOrAnotherKindsNameAddsNothing(): void
    {
        $declared = $this->observations->insert(
            StorageKind::Cookie,
            self::PREFIX . 'declared',
            ['status' => 'declared']
        );
        $ignored = $this->observations->insert(StorageKind::Cookie, self::PREFIX . 'ignored', ['status' => 'ignored']);
        $local = $this->observations->insert(StorageKind::LocalStorage, self::PREFIX . 'local');
        $counts = self::service(SightingCountsInterface::class);
        $names = [self::PREFIX . 'declared', self::PREFIX . 'ignored', self::PREFIX . 'local', self::PREFIX . 'never'];

        $counts->addDays(StorageKind::Cookie, $names, self::DAY, self::STORE, ObservationState::Before, 10);
        $counts->addPages(StorageKind::Cookie, $names, '/bags.html', self::DAY, 10, SightingPageInterface::MAX_PAGES);

        foreach ([$declared, $ignored, $local] as $id) {
            self::assertSame([], $this->sightings->days($id));
            self::assertSame([], $this->sightings->pages($id));
        }
    }

    public function testANameIsComparedByteByByte(): void
    {
        $id = $this->observations->insert(StorageKind::Cookie, self::PREFIX . 'Case');

        self::service(SightingCountsInterface::class)->addDays(
            StorageKind::Cookie,
            [self::PREFIX . 'case'],
            self::DAY,
            self::STORE,
            ObservationState::Before,
            1
        );

        self::assertSame([], $this->sightings->days($id));
    }

    public function testANameKeepsAtMostTenPagesAndAKeptPageStillCountsAndMovesOn(): void
    {
        $id = $this->observations->insert(StorageKind::Cookie, self::PREFIX . 'pages');
        $counts = self::service(SightingCountsInterface::class);
        $name = [self::PREFIX . 'pages'];
        $most = SightingPageInterface::MAX_PAGES;
        for ($page = 1; $page <= 12; $page++) {
            $counts->addPages(StorageKind::Cookie, $name, '/p' . $page, '2001-03-01', 10, $most);
        }
        $counts->addPages(StorageKind::Cookie, $name, '/p3', '2001-03-04', 10, $most);
        $counts->addPages(StorageKind::Cookie, $name, '/p3', '2001-03-02', 1, $most);

        $pages = $this->sightings->pages($id);

        self::assertCount(10, $pages);
        self::assertArrayNotHasKey('/p11', $pages);
        self::assertArrayNotHasKey('/p12', $pages);
        self::assertSame([21, '2001-03-04'], $pages['/p3'] ?? null, 'Its last day never moves back.');
    }

    public function testTheSessionsThatReportAddUpPerDayAndStoreAndAreReadOverARange(): void
    {
        $counts = self::service(SightingCountsInterface::class);
        $counts->addReport('2001-03-01', self::STORE, 10);
        $counts->addReport('2001-03-01', self::STORE, 10);
        $counts->addReport('2001-03-02', self::OTHER_STORE, 4);
        $counts->addReport('2001-03-09', self::STORE, 100);

        self::assertSame(20, $this->sightings->reports('2001-03-01', self::STORE));
        self::assertSame(24, self::service(SightingRowsInterface::class)->reports('2001-03-01', '2001-03-08'));
    }

    public function testThePagesOfObservationsAreReadTheMostSeenFirstUpToTheLimit(): void
    {
        $first = $this->observations->insert(StorageKind::Cookie, self::PREFIX . 'first');
        $second = $this->observations->insert(StorageKind::Cookie, self::PREFIX . 'second');
        $this->sightings->insertPage($first, '/a', 5, '2001-03-01');
        $this->sightings->insertPage($first, '/b', 50, '2001-03-01');
        $this->sightings->insertPage($first, '/c', 20, '2001-03-01');
        $this->sightings->insertPage($second, '/x', 1, '2001-03-03');

        $pages = self::service(SightingRowsInterface::class)->pages([$first, $second], 2);

        self::assertSame(
            [
                $first => [
                    ['path' => '/b', 'sightings' => 50, 'last_seen_on' => '2001-03-01'],
                    ['path' => '/c', 'sightings' => 20, 'last_seen_on' => '2001-03-01'],
                ],
                $second => [['path' => '/x', 'sightings' => 1, 'last_seen_on' => '2001-03-03']],
            ],
            $pages
        );
    }

    public function testTheFlaggedReadListsWaitingNamesSeenWithoutConsentSinceTheDayWithEveryStateSeen(): void
    {
        $before = $this->observations->insert(
            StorageKind::Cookie,
            self::PREFIX . 'before',
            ['initiator' => 'a.example']
        );
        $allowed = $this->observations->insert(StorageKind::Cookie, self::PREFIX . 'allowed');
        $early = $this->observations->insert(StorageKind::Cookie, self::PREFIX . 'early');
        $ignored = $this->observations->insert(StorageKind::Cookie, self::PREFIX . 'ignored', ['status' => 'ignored']);
        $this->sightings->insertDay($before, '2001-03-05', self::STORE, 'before', 30);
        $this->sightings->insertDay($before, '2001-03-06', self::OTHER_STORE, '', 5);
        $this->sightings->insertDay($allowed, '2001-03-05', self::STORE, 'allowed', 99);
        $this->sightings->insertDay($early, '2001-02-01', self::STORE, 'refused', 99);
        $this->sightings->insertDay($ignored, '2001-03-05', self::STORE, 'refused', 99);

        $rows = array_values(array_filter(
            self::service(SightingRowsInterface::class)->flaggedWaiting('2001-03-01'),
            static fn (array $row): bool => str_starts_with($row['name'], self::PREFIX)
        ));

        self::assertCount(1, $rows);
        self::assertSame(
            [self::PREFIX . 'before', 'a.example', 35],
            [$rows[0]['name'], $rows[0]['initiator'], $rows[0]['sightings']]
        );
        $states = $rows[0]['states'];
        sort($states);
        self::assertSame(['', 'before'], $states);
    }

    public function testDayCountsBeforeTheDayAndPagesNotSeenSinceItGoInBatches(): void
    {
        $id = $this->observations->insert(StorageKind::Cookie, self::PREFIX . 'old');
        $this->sightings->insertDay($id, '2001-01-01', self::STORE, 'before', 1);
        $this->sightings->insertDay($id, '2001-01-02', self::STORE, 'before', 1);
        $this->sightings->insertDay($id, '2001-03-01', self::STORE, 'before', 1);
        $this->sightings->insertPage($id, '/old', 1, '2001-01-01');
        $this->sightings->insertPage($id, '/kept', 1, '2001-03-01');
        $prune = self::service(SightingPruneRowsInterface::class);

        self::assertSame(1, $prune->deleteDaysBefore('2001-03-01', 1));
        self::assertSame(1, $prune->deleteDaysBefore('2001-03-01', 1000));
        self::assertSame(1, $prune->deletePagesSeenBefore('2001-03-01', 1000));

        self::assertSame([self::KEPT_DAY => 1], $this->sightings->days($id));
        self::assertSame(['/kept' => [1, '2001-03-01']], $this->sightings->pages($id));
    }

    public function testDeletingAnObservationTakesItsCountsWithIt(): void
    {
        $id = $this->observations->insert(StorageKind::Cookie, self::PREFIX . 'gone');
        $this->sightings->insertDay($id, self::DAY, self::STORE, 'before', 3);
        $this->sightings->insertPage($id, '/gone', 3, self::DAY);

        $this->sightings->deleteObservation($id);

        self::assertSame([], $this->sightings->days($id));
        self::assertSame([], $this->sightings->pages($id));
    }

    /**
     * A service the container builds
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private static function service(string $type): object
    {
        $service = Bootstrap::getObjectManager()->get($type);
        self::assertInstanceOf($type, $service);

        return $service;
    }
}
