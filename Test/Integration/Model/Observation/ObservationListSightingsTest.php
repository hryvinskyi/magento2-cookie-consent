<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\ObservationListPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Api\Data\SightingPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\ObservationListInterface;
use Hryvinskyi\CookieConsent\Api\ObservationListQueryFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Config\VisitSettings;
use Hryvinskyi\CookieConsent\Model\Observation\SightingRowsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\SightingShare;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\SightingTableRows;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The inbox's sightings through the real container and tables: the waiting tab flagged first, then the most seen,
 * each row with its worst state, its sightings and share of the last seven days, its pages and store views, and the
 * flagged-only filter
 *
 * Every row a test stores carries a name with the test's own word, and every search names that word; the counts lie
 * on today and the days before it (UTC), under store ids no store has. Visit counting is off, so shares are of the
 * reporting sessions. The isolating transaction rolls back every row.
 */
#[DbIsolation(true)]
#[Config(VisitSettings::XML_PATH_COUNT_VISITS, '0')]
class ObservationListSightingsTest extends TestCase
{
    private const PREFIX = ObservationTableRows::PREFIX . 'ccseen_';
    private const WORD = 'CCSEEN';
    private const STORE = 9401;
    private const OTHER_STORE = 9402;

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

    public function testWaitingRowsComeBeforeAChoiceThenAfterARefusalThenTheMostSeenThenTheNewestSeen(): void
    {
        $allowedWide = $this->waiting('allowed_wide', 2);
        $refused = $this->waiting('refused', 1);
        $unseenNewest = $this->waiting('unseen_newest', 0);
        $before = $this->waiting('before', 3);
        $allowedNarrow = $this->waiting('allowed_narrow', 1);
        $this->sightings->insertDay($allowedWide, $this->day(0), self::STORE, 'allowed', 900);
        $this->sightings->insertDay($refused, $this->day(1), self::STORE, 'refused', 5);
        $this->sightings->insertDay($refused, $this->day(1), self::STORE, 'allowed', 500);
        $this->sightings->insertDay($before, $this->day(2), self::STORE, 'before', 1);
        $this->sightings->insertDay($allowedNarrow, $this->day(0), self::STORE, '', 10);

        self::assertSame(
            [$before, $refused, $allowedWide, $allowedNarrow, $unseenNewest],
            $this->ids($this->page(false))
        );
    }

    public function testARowCarriesItsWorstStateItsWeeksSightingsItsShareItsPagesAndItsStoreViews(): void
    {
        $id = $this->waiting('fields', 0);
        $this->sightings->insertDay($id, $this->day(0), self::OTHER_STORE, 'allowed', 30);
        $this->sightings->insertDay($id, $this->day(6), self::STORE, 'refused', 12);
        $this->sightings->insertDay($id, $this->day(7), self::STORE, 'before', 1000);
        $this->sightings->insertPage($id, '/bags.html', 20, $this->day(0));
        $this->sightings->insertPage($id, '/', 22, $this->day(1));

        $row = $this->page(false)->getRows()[0] ?? null;

        self::assertNotNull($row);
        self::assertSame(ObservationState::Refused, $row->getFlag(), 'The day before the week does not count.');
        self::assertSame(42, $row->getSightings());
        self::assertSame([self::STORE, self::OTHER_STORE], $row->getStoreIds());
        self::assertSame(ShareBasis::Reports, $row->getShareBasis());
        $reports = self::service(SightingRowsInterface::class)->reports($this->day(6), $this->day(0));
        self::assertSame((new SightingShare())->share(42, $reports), $row->getShare());
        self::assertSame(
            [['/', 22, $this->day(1)], ['/bags.html', 20, $this->day(0)]],
            array_map(
                static fn (SightingPageInterface $page): array => [
                    $page->getPath(),
                    $page->getSightings(),
                    $page->getLastSeenOn(),
                ],
                $row->getPages()
            )
        );
    }

    public function testTheFlaggedOnlyFilterKeepsTheNamesSeenWithoutConsentThisWeekInTheCountAndThePage(): void
    {
        $before = $this->waiting('only_before', 0);
        $refused = $this->waiting('only_refused', 0);
        $allowed = $this->waiting('only_allowed', 0);
        $old = $this->waiting('only_old', 0);
        $this->waiting('only_unseen', 0);
        $this->sightings->insertDay($before, $this->day(0), self::STORE, 'before', 1);
        $this->sightings->insertDay($refused, $this->day(3), self::STORE, 'refused', 1);
        $this->sightings->insertDay($allowed, $this->day(0), self::STORE, 'allowed', 1);
        $this->sightings->insertDay($old, $this->day(8), self::STORE, 'before', 1);

        $page = $this->page(true);

        self::assertSame([$before, $refused], $this->ids($page));
        self::assertSame(2, $page->getTotal());
        self::assertSame(5, $this->page(false)->getTotal());
    }

    /**
     * Store a waiting row with the test's word, last seen the given days ago
     *
     * @param string $suffix
     * @param int $daysAgo
     * @return int
     */
    private function waiting(string $suffix, int $daysAgo): int
    {
        $id = $this->observations->insert(
            StorageKind::Cookie,
            self::PREFIX . $suffix,
            ['last_seen_on' => $this->day($daysAgo), 'first_seen_on' => $this->day(10)]
        );
        self::assertGreaterThan(0, $id);

        return $id;
    }

    /**
     * The UTC day the given days before today
     *
     * @param int $daysAgo
     * @return string
     */
    private function day(int $daysAgo): string
    {
        return gmdate('Y-m-d', time() - $daysAgo * 86400);
    }

    private function page(bool $flaggedOnly): ObservationListPageInterface
    {
        $query = self::service(ObservationListQueryFactoryInterface::class)
            ->create(ObservationStatus::Waiting, self::WORD, 0, 50, $flaggedOnly);

        return self::service(ObservationListInterface::class)->list($query);
    }

    /**
     * @param ObservationListPageInterface $page
     * @return list<int>
     */
    private function ids(ObservationListPageInterface $page): array
    {
        return array_map(
            static fn (ObservationListRowInterface $row): int => $row->getObservation()->getId(),
            $page->getRows()
        );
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
