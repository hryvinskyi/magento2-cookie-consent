<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\ObservationListPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListQueryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\ObservationCountsInterface;
use Hryvinskyi\CookieConsent\Api\ObservationListInterface;
use Hryvinskyi\CookieConsent\Api\ObservationListQueryFactoryInterface;
use Hryvinskyi\CookieConsent\Api\ObservationRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Declaration\StoreProvider;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionStoreInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The inbox as the admin page lists it, through the real container and tables: each tab's rows and order, the
 * search, the counts, and a page read in the same number of queries whatever it holds; the sightings are proved by
 * {@see ObservationListSightingsTest}
 *
 * Every row a test stores carries a name with the test's own word, and every search names that word, so the
 * sandbox's own observations never take part. The list writes nothing; the isolating transaction rolls back every
 * row and tracker, and the announced policy change is flushed afterwards.
 */
#[DbIsolation(true)]
class ObservationListTest extends TestCase
{
    private const PREFIX = ObservationTableRows::PREFIX . 'cclist_';
    private const WORD = 'CCLIST';
    private const ADVISOR = 'cclistadvisor';

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var ObservationTableRows
     */
    private ObservationTableRows $table;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->table = $this->make(ObservationTableRows::class);
    }

    protected function tearDown(): void
    {
        $this->make(PolicyChangeInterface::class)->flush();
    }

    public function testWaitingRowsComeNewestSeenFirstWithTheCataloguesSuggestion(): void
    {
        $older = $this->insert('waiting_older', ['last_seen_on' => '2026-11-10']);
        $newest = $this->insert('waiting_newest', ['last_seen_on' => '2026-11-14']);
        $middle = $this->insert('waiting_middle', ['last_seen_on' => '2026-11-12']);
        $this->suggest($newest, 'catalog', 'statistics', 1.0, 'Example Analytics Ltd');
        $this->suggest($middle, self::ADVISOR, 'marketing', 0.6, '');

        $page = $this->page(ObservationStatus::Waiting);

        self::assertSame([$newest, $middle, $older], $this->ids($page));
        self::assertSame(3, $page->getTotal());
        self::assertFalse($page->hasMore());
        [$first, $second, $third] = $page->getRows();
        $catalogue = $first->getCatalogueSuggestion();
        self::assertNotNull($catalogue);
        self::assertSame('Example Analytics Ltd', $catalogue->getProvider());
        self::assertSame('statistics', $catalogue->getCategoryCode());
        self::assertFalse($first->hasOtherSuggestions());
        self::assertNull($second->getCatalogueSuggestion());
        self::assertTrue($second->hasOtherSuggestions());
        self::assertNull($third->getDecidedAt());
        self::assertSame('', $third->getDecidedBy());
    }

    public function testDeclaredRowsListTheAutomaticOnesNobodyReviewedFirstThenTheNewestDecided(): void
    {
        $automatic = $this->insert('auto', [
            'status' => 'declared',
            'tracker_id' => $this->tracker('auto', false),
            'decided_at' => gmdate('Y-m-d H:i:s', time() - 3 * 86400),
        ]);
        $this->suggest($automatic, self::ADVISOR, 'statistics', 0.7, 'Example Analytics Ltd');
        $yesterday = time() - 86400;
        $recent = $this->insert('recent', [
            'status' => 'declared',
            'tracker_id' => $this->tracker('recent', true),
            'decided_at' => gmdate('Y-m-d H:i:s', $yesterday),
            'decided_by' => 'jane.admin',
        ]);
        $earlier = $this->insert('earlier', [
            'status' => 'declared',
            'tracker_id' => $this->tracker('earlier', true),
            'decided_at' => gmdate('Y-m-d H:i:s', time() - 2 * 86400),
            'decided_by' => 'john.admin',
        ]);

        $page = $this->page(ObservationStatus::Declared);

        self::assertSame([$automatic, $recent, $earlier], $this->ids($page));
        [$first, $second] = $page->getRows();
        self::assertTrue($first->isDeclaredAutomatically());
        self::assertSame(self::ADVISOR, $first->getAutomaticAdvisor());
        self::assertSame(0.7, $first->getAutomaticConfidence());
        self::assertFalse($first->isTrackerReviewed());
        self::assertSame(self::PREFIX . 'auto', $first->getTrackerPattern());
        self::assertSame('statistics', $first->getTrackerCategoryCode());
        self::assertSame('', $first->getDecidedBy());
        self::assertFalse($second->isDeclaredAutomatically());
        self::assertTrue($second->isTrackerReviewed());
        self::assertSame('jane.admin', $second->getDecidedBy());
        self::assertSame($yesterday, $second->getDecidedAt());
    }

    public function testIgnoredRowsComeNewestIgnoredFirstWithWhoIgnoredThem(): void
    {
        $earlier = $this->insert('ignored_earlier', [
            'status' => 'ignored',
            'decided_at' => gmdate('Y-m-d H:i:s', time() - 2 * 86400),
            'decided_by' => 'john.admin',
        ]);
        $later = $this->insert('ignored_later', [
            'status' => 'ignored',
            'decided_at' => gmdate('Y-m-d H:i:s', time() - 86400),
            'decided_by' => 'jane.admin',
        ]);

        $page = $this->page(ObservationStatus::Ignored);

        self::assertSame([$later, $earlier], $this->ids($page));
        self::assertSame('jane.admin', $page->getRows()[0]->getDecidedBy());
    }

    public function testTheSearchMatchesTheNameTheHostAndASuggestedProviderWithoutRegardToCase(): void
    {
        $byName = $this->insert('by_name');
        $byHost = $this->table->insert(StorageKind::Cookie, ObservationTableRows::PREFIX . 'host_only', [
            'initiator' => 'static.cclist-host.example',
        ]);
        $byProvider = $this->table->insert(StorageKind::Cookie, ObservationTableRows::PREFIX . 'provider_only');
        $this->suggest($byProvider, 'catalog', 'statistics', 1.0, 'Cclist Analytics Ltd');
        $this->table->insert(StorageKind::Cookie, ObservationTableRows::PREFIX . 'unrelated');

        $found = $this->page(ObservationStatus::Waiting);

        self::assertEqualsCanonicalizing([$byName, $byHost, $byProvider], $this->ids($found));
        self::assertSame(0, $this->page(ObservationStatus::Waiting, self::WORD . '%')->getTotal(), 'A % is literal.');
        self::assertSame(0, $this->page(ObservationStatus::Ignored)->getTotal(), 'Only the tab\'s status is listed.');
    }

    #[Config('general/store_information/name', 'Northwind Lights', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheStoreAsSuggestedProviderIsFoundByTheStoresNameAndNeverByHowItIsStored(): void
    {
        $this->make(StoreProvider::class)->forget();
        $own = $this->table->insert(StorageKind::Cookie, ObservationTableRows::PREFIX . 'own_session');
        $this->suggest($own, 'catalog', 'necessary', 1.0, TrackerInterface::PROVIDER_STORE);

        self::assertSame([$own], $this->ids($this->page(ObservationStatus::Waiting, 'northwind')));
        self::assertSame(0, $this->page(ObservationStatus::Waiting, '@store')->getTotal());
    }

    public function testAPageIsASliceWithTheTotalAndWhetherMoreFollow(): void
    {
        foreach (range(1, 5) as $number) {
            $this->insert('slice_' . $number, ['last_seen_on' => sprintf('2026-11-%02d', $number)]);
        }

        $page = $this->page(ObservationStatus::Waiting, self::WORD, 1, 2);

        self::assertSame(5, $page->getTotal());
        self::assertTrue($page->hasMore());
        self::assertSame(
            [self::PREFIX . 'slice_4', self::PREFIX . 'slice_3'],
            array_map(
                static fn (ObservationListRowInterface $row): string => $row->getObservation()->getName(),
                $page->getRows()
            )
        );
        self::assertFalse($this->page(ObservationStatus::Waiting, self::WORD, 4, 2)->hasMore());
    }

    public function testTheCountsGrowByWhatEachStatusGained(): void
    {
        $counts = $this->make(ObservationCountsInterface::class);
        $before = [$counts->waiting(), $counts->declared(), $counts->ignored()];

        $this->insert('count_waiting');
        $this->insert('count_ignored', ['status' => 'ignored']);
        $this->insert('count_declared', ['status' => 'declared']);
        $this->insert('count_declared_too', ['status' => 'declared']);

        self::assertSame(
            [$before[0] + 1, $before[1] + 2, $before[2] + 1],
            [$counts->waiting(), $counts->declared(), $counts->ignored()]
        );
    }

    public function testAPageIsReadInTheSameNumberOfQueriesForTwoRowsAndForTwelve(): void
    {
        foreach (range(1, 2) as $number) {
            $id = $this->insert('few_' . $number, [
                'status' => 'declared',
                'tracker_id' => $this->tracker('few_' . $number, true),
            ]);
            $this->suggest($id, 'catalog', 'statistics', 1.0, 'Example Analytics Ltd');
        }
        $withTwo = $this->queries();
        foreach (range(1, 10) as $number) {
            $id = $this->insert('many_' . $number, [
                'status' => 'declared',
                'tracker_id' => $this->tracker('many_' . $number, false),
            ]);
            $this->suggest($id, self::ADVISOR, 'statistics', 0.8, '');
        }
        $withTwelve = $this->queries();

        self::assertSame($withTwo, $withTwelve);
        self::assertLessThanOrEqual(
            6,
            $withTwelve,
            'The basis of the shares (the counting moment, the visits or the reporting sessions), the count, the page'
            . ' with its trackers and sightings, the suggestions, the pages.'
        );
    }

    /**
     * The queries one declared page runs
     *
     * @return int
     */
    private function queries(): int
    {
        $connection = $this->make(ResourceConnection::class)->getConnection();
        self::assertInstanceOf(\Zend_Db_Adapter_Abstract::class, $connection);
        $query = $this->query(ObservationStatus::Declared, self::WORD, 0, 50);
        $list = $this->make(ObservationListInterface::class);
        $profiler = $connection->getProfiler();
        $profiler->clear();
        $profiler->setEnabled(true);
        try {
            $list->list($query);
        } finally {
            $profiler->setEnabled(false);
        }
        $count = $profiler->getTotalNumQueries();
        $profiler->clear();

        return $count;
    }

    private function page(
        ObservationStatus $tab,
        string $search = self::WORD,
        int $offset = 0,
        int $limit = 50
    ): ObservationListPageInterface {
        return $this->make(ObservationListInterface::class)->list($this->query($tab, $search, $offset, $limit));
    }

    private function query(
        ObservationStatus $tab,
        string $search,
        int $offset,
        int $limit
    ): ObservationListQueryInterface {
        return $this->make(ObservationListQueryFactoryInterface::class)->create($tab, $search, $offset, $limit);
    }

    /**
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
     * Store an observation named with the test's word; its id
     *
     * @param string $suffix
     * @param array<string, int|string|null> $columns
     * @return int
     */
    private function insert(string $suffix, array $columns = []): int
    {
        $id = $this->table->insert(StorageKind::Cookie, self::PREFIX . $suffix, $columns);
        self::assertGreaterThan(0, $id);

        return $id;
    }

    /**
     * Store a tracker of the name with the test's word, reviewed by a person or declared by the test advisor; its id
     */
    private function tracker(string $suffix, bool $reviewed): int
    {
        $factory = $this->make(TrackerFactoryInterface::class);
        $tracker = $reviewed
            ? $factory->observed(self::PREFIX . $suffix, StorageKind::Cookie, 'statistics', 'Example Analytics Ltd')
            : $factory->proposed(
                self::PREFIX . $suffix,
                StorageKind::Cookie,
                'statistics',
                'Example Analytics Ltd',
                '',
                '',
                '',
                self::ADVISOR,
                0.5,
                false
            );
        $id = $this->make(TrackerRepositoryInterface::class)->save($tracker)->getId();
        self::assertNotNull($id);

        return $id;
    }

    /**
     * Store an advisor's suggestion for the observation, of exactly its name
     */
    private function suggest(int $id, string $advisor, string $category, float $confidence, string $provider): void
    {
        $observation = $this->make(ObservationRepositoryInterface::class)->getById($id);
        $suggestion = $this->make(SuggestionFactoryInterface::class)->create(
            $observation,
            $advisor,
            $category,
            $observation->getName(),
            $confidence,
            $advisor !== TrackerInterface::ORIGIN_CATALOG,
            $provider
        );
        $this->make(SuggestionStoreInterface::class)->record($id, $advisor, gmdate('Y-m-d'), $suggestion);
    }

    /**
     * An object of the class from the container
     *
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private function make(string $class): object
    {
        $object = $this->objectManager->get($class);
        self::assertInstanceOf($class, $object);

        return $object;
    }
}
