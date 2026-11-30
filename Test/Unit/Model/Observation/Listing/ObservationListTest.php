<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Listing;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Api\Data\SightingPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListPage;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListPageFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListQuery;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListRow;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListRowFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListRowsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Observation;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationCounts;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationList;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationRowMapper;
use Hryvinskyi\CookieConsent\Model\Observation\SharePeriods;
use Hryvinskyi\CookieConsent\Model\Observation\SightingShare;
use Hryvinskyi\CookieConsent\Model\Observation\SightingStates;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting\Fake\SightingPageFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting\Fake\SightingRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting\Fake\VisitStatisticsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\GeneratedFactoryShell;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * A page of the inbox in a fixed number of reads, each row with the catalogue's suggestion, the tracker it was
 * declared as, who decided it, and its last seven days of sightings: the flag, the share and its basis, the pages
 * and the store views
 *
 * @phpstan-import-type ListTrackerRow from ObservationListRowsInterface
 */
class ObservationListTest extends TestCase
{
    /** 2026-11-15 13:00 UTC */
    private const NOW = 1794747600;

    /**
     * @var ListRowsFake
     */
    private ListRowsFake $rows;

    /**
     * @var SightingRowsFake
     */
    private SightingRowsFake $sightings;

    /**
     * @var VisitStatisticsFake
     */
    private VisitStatisticsFake $visits;

    protected function setUp(): void
    {
        if (!class_exists(ObservationInterfaceFactory::class)) {
            class_alias(GeneratedFactoryShell::class, ObservationInterfaceFactory::class);
        }
        $this->rows = new ListRowsFake();
        $this->sightings = new SightingRowsFake();
        $this->visits = new VisitStatisticsFake();
    }

    public function testARowCarriesItsWorstStateItsSightingsAndItsShareOfTheReportingSessions(): void
    {
        $this->rows->total = 2;
        $this->rows->rows = [
            ListRowsFake::row(
                1,
                '_recUser_1',
                sightings: 310,
                states: ['allowed', 'before', ''],
                storeIds: [1, 2]
            ),
            ListRowsFake::row(2, 'wishlist_guest', sightings: 40, states: ['allowed']),
        ];
        $this->sightings->reportCount = 1000;

        [$flagged, $allowed] = $this->list()->list(new ObservationListQuery(ObservationStatus::Waiting))->getRows();

        self::assertSame(
            [ObservationState::Before, 310, 0.31, ShareBasis::Reports, [1, 2]],
            [
                $flagged->getFlag(),
                $flagged->getSightings(),
                $flagged->getShare(),
                $flagged->getShareBasis(),
                $flagged->getStoreIds(),
            ]
        );
        self::assertSame([ObservationState::Allowed, 0.04], [$allowed->getFlag(), $allowed->getShare()]);
    }

    public function testWhileVisitsWereCountedTheWholeWeekTheShareIsOfTheVisits(): void
    {
        $this->visits->counted = true;
        $this->visits->perDay = ['2026-11-14' => ['asked' => 1500], '2026-11-15' => ['returning' => 500]];
        $this->rows->total = 1;
        $this->rows->rows = [ListRowsFake::row(1, '_pins_unauth', sightings: 500, states: ['refused'])];

        $row = $this->list()->list(new ObservationListQuery(ObservationStatus::Waiting))->getRows()[0] ?? null;

        self::assertNotNull($row);
        self::assertSame([0.25, ShareBasis::Visits], [$row->getShare(), $row->getShareBasis()]);
        self::assertSame(
            [],
            array_values(array_filter(
                $this->sightings->queries,
                static fn (string $query): bool => str_starts_with($query, 'reports')
            )),
            'The reporting sessions are not read.'
        );
    }

    public function testARowSeenOnlyUnderAnUnknownStateOrNotAtAllHasNoFlagAndNoShare(): void
    {
        $this->rows->total = 2;
        $this->rows->rows = [
            ListRowsFake::row(1, '_old_script', sightings: 30, states: ['']),
            ListRowsFake::row(2, '_not_seen_this_week'),
        ];

        [$unknown, $unseen] = $this->list()->list(new ObservationListQuery(ObservationStatus::Waiting))->getRows();

        self::assertSame(ObservationState::Unknown, $unknown->getFlag());
        self::assertSame(0.0, $unknown->getShare(), 'No session was counted, so no share.');
        self::assertSame([ObservationState::Unknown, 0, [], []], [
            $unseen->getFlag(),
            $unseen->getSightings(),
            $unseen->getPages(),
            $unseen->getStoreIds(),
        ]);
    }

    public function testARowListsItsPagesTheMostSeenFirstAndTenAtMost(): void
    {
        $this->rows->total = 1;
        $this->rows->rows = [ListRowsFake::row(7, '_track_id', sightings: 100, states: ['before'])];
        for ($page = 1; $page <= 12; $page++) {
            $this->sightings->pageRows[7][] = [
                'path' => '/p' . $page,
                'sightings' => 100 - $page,
                'last_seen_on' => '2026-11-15',
            ];
        }

        $row = $this->list()->list(new ObservationListQuery(ObservationStatus::Waiting))->getRows()[0] ?? null;

        self::assertNotNull($row);
        $pages = $row->getPages();
        self::assertCount(SightingPageInterface::MAX_PAGES, $pages);
        self::assertSame(
            ['/p1', 99, '2026-11-15'],
            [$pages[0]->getPath(), $pages[0]->getSightings(), $pages[0]->getLastSeenOn()]
        );
        self::assertSame('/p10', $pages[9]->getPath());
        self::assertContains('pages 7 10', $this->sightings->queries);
    }

    public function testTheSightingsAreReadSinceSixDaysBeforeToday(): void
    {
        $this->rows->total = 1;
        $this->rows->rows = [ListRowsFake::row(1, '_a')];

        $this->list()->list(new ObservationListQuery(ObservationStatus::Waiting));

        self::assertSame(['2026-11-09'], $this->rows->since);
    }

    public function testAFlaggedOnlyQueryCountsAndPagesTheFlaggedOnesSinceTheFirstDay(): void
    {
        $this->rows->total = 1;
        $this->rows->rows = [ListRowsFake::row(1, '_a', sightings: 5, states: ['before'])];

        $this->list()->list(new ObservationListQuery(ObservationStatus::Waiting, '', 0, 50, true));

        self::assertSame(
            ['count waiting  flagged since 2026-11-09', 'page waiting 0 50 flagged', 'suggestions 1'],
            $this->rows->queries
        );
    }

    public function testAPageIsAFixedNumberOfReadsWhateverItHolds(): void
    {
        $this->rows->total = 120;
        for ($id = 1; $id <= 50; $id++) {
            $this->rows->rows[] = ListRowsFake::row($id, '_name_' . $id);
        }

        $page = $this->list()->list(new ObservationListQuery(ObservationStatus::Waiting, ' hj ', 50, 50));

        self::assertCount(50, $page->getRows());
        self::assertSame(120, $page->getTotal());
        self::assertTrue($page->hasMore());
        self::assertCount(3, $this->rows->queries);
        self::assertSame('count waiting hj', $this->rows->queries[0], 'The search is trimmed.');
        self::assertSame('page waiting 50 50', $this->rows->queries[1]);
        self::assertCount(2, $this->sightings->queries, 'The reporting sessions and the pages of the page.');
        self::assertSame(['counted 2026-11-09 2026-11-15'], $this->visits->asked);
    }

    public function testTheLastPageHasNoMoreAndAnOffsetPastTheEndReadsNoPage(): void
    {
        $this->rows->total = 2;
        $this->rows->rows = [ListRowsFake::row(1, '_a'), ListRowsFake::row(2, '_b')];

        $last = $this->list()->list(new ObservationListQuery(ObservationStatus::Waiting));
        self::assertFalse($last->hasMore());

        $this->rows->queries = [];
        $past = $this->list()->list(new ObservationListQuery(ObservationStatus::Waiting, '', 2));
        self::assertSame([], $past->getRows());
        self::assertSame(['count waiting ', 'suggestions '], $this->rows->queries);
    }

    public function testARowCarriesTheCataloguesSuggestionAndWhetherAnyOtherAdvisorProposedOne(): void
    {
        $this->rows->total = 3;
        $this->rows->rows = [
            ListRowsFake::row(1, '_ex_a'),
            ListRowsFake::row(2, '_ex_b'),
            ListRowsFake::row(3, '_ex_c'),
        ];
        $this->rows->suggestionRows = [
            1 => [ListRowsFake::suggestion('catalog', '_ex_a', provider: 'Example Ltd')],
            2 => [ListRowsFake::suggestion('model', '_ex_b', confidence: 0.8)],
            3 => [
                ListRowsFake::suggestion('catalog', '_ex_c'),
                ListRowsFake::suggestion('model', '_unmatched_pattern', confidence: 0.8),
            ],
        ];

        [$first, $second, $third] = $this->list()->list(new ObservationListQuery(ObservationStatus::Waiting))
            ->getRows();

        self::assertSame('Example Ltd', $first->getCatalogueSuggestion()?->getProvider());
        self::assertFalse($first->hasOtherSuggestions());
        self::assertNull($second->getCatalogueSuggestion());
        self::assertTrue($second->hasOtherSuggestions());
        self::assertNotNull($third->getCatalogueSuggestion());
        self::assertFalse(
            $third->hasOtherSuggestions(),
            'A stored suggestion the factory refuses today reads as absent.'
        );
    }

    public function testAnAutomaticDeclarationNamesItsAdvisorAndConfidenceAndAReviewedOneIsAPersons(): void
    {
        $this->rows->total = 3;
        $this->rows->rows = [
            ListRowsFake::row(
                1,
                '_auto',
                ['status' => 'declared', 'tracker_id' => 11],
                $this->tracker('_auto', false, 'model', 0.5),
                1794500000
            ),
            ListRowsFake::row(
                2,
                '_auto_catalogue',
                ['status' => 'declared', 'tracker_id' => 12],
                $this->tracker('_auto_catalogue', false, 'catalog', null),
                1794400000
            ),
            ListRowsFake::row(
                3,
                '_by_hand',
                ['status' => 'declared', 'tracker_id' => 13],
                $this->tracker('_by_hand', true, 'manual', null),
                1794300000,
                'jane.admin'
            ),
        ];
        $this->rows->suggestionRows = [
            1 => [ListRowsFake::suggestion('model', '_auto', confidence: 0.85)],
            2 => [ListRowsFake::suggestion('catalog', '_auto_catalogue')],
        ];

        [$model, $catalogue, $byHand] = $this->list()->list(new ObservationListQuery(ObservationStatus::Declared))
            ->getRows();

        self::assertTrue($model->isDeclaredAutomatically());
        self::assertSame('model', $model->getAutomaticAdvisor());
        self::assertSame(0.85, $model->getAutomaticConfidence(), 'The confidence the advisor stored.');
        self::assertSame(11, $model->getObservation()->getTrackerId());
        self::assertSame('_auto', $model->getTrackerPattern());
        self::assertSame('statistics', $model->getTrackerCategoryCode());
        self::assertSame('Example Ltd', $model->getTrackerProvider());
        self::assertFalse($model->isTrackerReviewed());
        self::assertSame(1794500000, $model->getDecidedAt());
        self::assertSame('', $model->getDecidedBy());
        self::assertSame('catalog', $catalogue->getAutomaticAdvisor());
        self::assertSame(1.0, $catalogue->getAutomaticConfidence());
        self::assertFalse($byHand->isDeclaredAutomatically());
        self::assertSame('', $byHand->getAutomaticAdvisor());
        self::assertNull($byHand->getAutomaticConfidence());
        self::assertTrue($byHand->isTrackerReviewed());
        self::assertSame('jane.admin', $byHand->getDecidedBy());
    }

    public function testADeclaredRowWhoseTrackerIsGoneHasNoTrackerFieldsAndAHandEditedRowIsLeftOut(): void
    {
        $this->rows->total = 2;
        $this->rows->rows = [
            ListRowsFake::row(1, '_gone', ['status' => 'declared'], null, 1794500000, 'jane.admin'),
            ListRowsFake::row(2, '_edited', ['status' => 'not-a-status']),
        ];

        $rows = $this->list()->list(new ObservationListQuery(ObservationStatus::Declared))->getRows();

        self::assertCount(1, $rows);
        self::assertSame('', $rows[0]->getTrackerPattern());
        self::assertFalse($rows[0]->isTrackerReviewed());
        self::assertFalse($rows[0]->isDeclaredAutomatically());
        self::assertSame('jane.admin', $rows[0]->getDecidedBy());
    }

    public function testTheCountsAskOneCountEachWithoutASearch(): void
    {
        $this->rows->total = 4;
        $counts = new ObservationCounts($this->rows);

        self::assertSame(4, $counts->waiting());
        self::assertSame(4, $counts->declared());
        self::assertSame(4, $counts->ignored());
        self::assertSame(['count waiting ', 'count declared ', 'count ignored '], $this->rows->queries);
    }

    public function testAQueryRefusesAnOffsetOrALimitOutOfRange(): void
    {
        $refused = 0;
        foreach ([[-1, 50], [0, 0], [0, 201]] as [$offset, $limit]) {
            try {
                new ObservationListQuery(ObservationStatus::Waiting, '', $offset, $limit);
            } catch (\InvalidArgumentException) {
                ++$refused;
            }
        }
        self::assertSame(3, $refused, 'A query out of range is never made.');
        self::assertSame(200, (new ObservationListQuery(ObservationStatus::Ignored, '', 0, 200))->getLimit());
    }

    /**
     * @return ListTrackerRow
     */
    private function tracker(string $pattern, bool $reviewed, string $origin, ?float $confidence): array
    {
        return [
            'pattern' => $pattern,
            'category_code' => 'statistics',
            'provider' => 'Example Ltd',
            'is_reviewed' => $reviewed,
            'origin' => $origin,
            'confidence' => $confidence,
        ];
    }

    private function list(): ObservationList
    {
        return new ObservationList(
            $this->rows,
            new ObservationRowMapper($this->observationFactory()),
            new SuggestionFactoryFake(),
            new class implements ObservationListRowFactoryInterface {
                public function create(
                    ObservationInterface $observation,
                    ObservationState $flag,
                    int $sightings,
                    float $share,
                    ShareBasis $shareBasis,
                    array $pages,
                    array $storeIds,
                    bool $otherSuggestions,
                    string $decidedBy,
                    string $trackerPattern,
                    string $trackerCategoryCode,
                    string $trackerProvider,
                    bool $trackerReviewed,
                    string $automaticAdvisor,
                    ?int $decidedAt,
                    ?float $automaticConfidence,
                    ?SuggestionInterface $catalogueSuggestion
                ): ObservationListRowInterface {
                    return new ObservationListRow(
                        $observation,
                        $flag,
                        $sightings,
                        $share,
                        $shareBasis,
                        $pages,
                        $storeIds,
                        $otherSuggestions,
                        $decidedBy,
                        $trackerPattern,
                        $trackerCategoryCode,
                        $trackerProvider,
                        $trackerReviewed,
                        $automaticAdvisor,
                        $decidedAt,
                        $automaticConfidence,
                        $catalogueSuggestion
                    );
                }
            },
            new class implements ObservationListPageFactoryInterface {
                public function create(array $rows, int $total, bool $more): ObservationListPageInterface
                {
                    return new ObservationListPage($rows, $total, $more);
                }
            },
            new SharePeriods(new ClockFake(self::NOW), $this->visits, $this->sightings, new SightingShare()),
            $this->sightings,
            new SightingShare(),
            new SightingPageFactoryFake(),
            new SightingStates()
        );
    }

    /**
     * Stands in for the generated factory of the observation contract, building the real observation
     */
    private function observationFactory(): ObservationInterfaceFactory
    {
        return new class extends ObservationInterfaceFactory {
            public function __construct()
            {
            }

            /**
             * @param array<string, mixed> $data
             */
            public function create(array $data = []): ObservationInterface
            {
                /**
                 * @var array{
                 *     id: int,
                 *     storageKind: StorageKind,
                 *     name: string,
                 *     status: ObservationStatus,
                 *     evidence: Evidence,
                 *     daysSeen: int,
                 *     firstSeenOn: string,
                 *     lastSeenOn: string,
                 *     path: string,
                 *     initiator: string,
                 *     trackerId: int|null,
                 *     autoBarred: bool
                 * } $data
                 */
                return new Observation(
                    $data['id'],
                    $data['storageKind'],
                    $data['name'],
                    $data['status'],
                    $data['evidence'],
                    $data['daysSeen'],
                    $data['firstSeenOn'],
                    $data['lastSeenOn'],
                    $data['path'],
                    $data['initiator'],
                    $data['trackerId'],
                    $data['autoBarred']
                );
            }
        };
    }
}
