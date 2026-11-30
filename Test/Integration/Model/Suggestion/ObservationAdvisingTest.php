<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\AdvisingReportInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\ObservationAdvisingInterface;
use Hryvinskyi\CookieConsent\Api\ObservationAdvisorInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisingPass;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisorPool;
use Hryvinskyi\CookieConsent\Model\Suggestion\CatalogueAdvisor;
use Hryvinskyi\CookieConsent\Model\Suggestion\DecisionSweep;
use Hryvinskyi\CookieConsent\Model\Suggestion\DueObservationsInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\ObservationAdvising;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\LimitedNothingAdvisor;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\MovableClock;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\SuggestionTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\TestDecidableObservations;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\TestDueObservations;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The advising run through the real container and database: the catalogue's proposal, the order and fairness of
 * the due query, an advisor's attempt limit across days, a person's single observation, and the transaction rule
 *
 * The run refuses to start inside a transaction, so these tests run without the isolating one and remove what they
 * stored: every observation they insert by id (its suggestion rows go with it), the rows of the test advisor, and
 * the seeded tracker one test takes away is put back as it was — in the test's own `finally`, and again by the
 * clean-up, each step of which runs whatever the others do.
 */
#[DbIsolation(false)]
class ObservationAdvisingTest extends TestCase
{
    private const CATALOGUE_NAME = 'product_data_storage';

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var ObservationTableRows
     */
    private ObservationTableRows $observations;

    /**
     * @var SuggestionTableRows
     */
    private SuggestionTableRows $rows;

    /**
     * @var list<int>
     */
    private array $inserted = [];

    /**
     * @var array<string, mixed>|null
     */
    private ?array $takenTracker = null;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $observations = $this->objectManager->get(ObservationTableRows::class);
        $rows = $this->objectManager->get(SuggestionTableRows::class);
        self::assertInstanceOf(ObservationTableRows::class, $observations);
        self::assertInstanceOf(SuggestionTableRows::class, $rows);
        $this->observations = $observations;
        $this->rows = $rows;
        $this->observations->removeTestRows();
    }

    protected function tearDown(): void
    {
        $taken = $this->takenTracker;
        $this->takenTracker = null;
        SuggestionTableRows::inEveryCase([
            fn () => $taken === null ? null : $this->rows->putTracker($taken),
            fn () => $this->rows->removeObservations($this->inserted),
            fn () => $this->observations->removeTestRows(),
            fn () => $this->rows->removeAdvisorRows(LimitedNothingAdvisor::CODE),
        ]);
    }

    public function testTheCatalogueProposesWhatItKnowsAndIsNotAskedAgain(): void
    {
        self::assertNotNull(
            $this->rows->tracker(StorageKind::LocalStorage->value, self::CATALOGUE_NAME),
            'The sandbox lacks the seeded local-storage tracker "' . self::CATALOGUE_NAME . '"; this test takes it'
                . ' away and puts it back, and cannot run without it. Reinstall the sandbox.'
        );
        $this->takenTracker = $this->rows->takeTracker(StorageKind::LocalStorage->value, self::CATALOGUE_NAME);
        try {
            $this->assertTheCatalogueProposesAndIsNotAskedAgain();
        } finally {
            $taken = $this->takenTracker;
            $this->takenTracker = null;
            if ($taken !== null) {
                $this->rows->putTracker($taken);
            }
        }
        self::assertNotNull($this->rows->tracker(StorageKind::LocalStorage->value, self::CATALOGUE_NAME));
    }

    /**
     * With the seeded tracker away, the catalogue proposes its entry once and is not asked about it again
     *
     * The pool holds the container's catalogue alone: another module's advisor that answers unavailable is called
     * on every run without spending an attempt, and would be counted as looked at each time.
     *
     * @return void
     */
    private function assertTheCatalogueProposesAndIsNotAskedAgain(): void
    {
        $id = $this->insert(StorageKind::LocalStorage, self::CATALOGUE_NAME);
        $catalogue = $this->objectManager->get(CatalogueAdvisor::class);
        self::assertInstanceOf(CatalogueAdvisor::class, $catalogue);
        $advising = $this->advising([TrackerInterface::ORIGIN_CATALOG => $catalogue]);

        $report = $advising->adviseOne($id);

        self::assertSame(1, $report->getObservations());
        self::assertSame(1, $report->getSuggestions());
        $suggestions = $this->repository()->forObservation($id);
        self::assertCount(1, $suggestions);
        self::assertSame('catalog', $suggestions[0]->getAdvisor());
        self::assertSame(self::CATALOGUE_NAME, $suggestions[0]->getPattern());
        self::assertSame('preferences', $suggestions[0]->getCategoryCode());
        self::assertSame(
            'Keeps the details of products you viewed or compared, to show them again.',
            $suggestions[0]->getPurpose()
        );
        self::assertSame(1.0, $suggestions[0]->getConfidence());
        self::assertFalse($suggestions[0]->isEstimated());

        $again = $advising->adviseOne($id);

        self::assertSame(0, $again->getObservations());
        self::assertSame('1', SuggestionTableRows::text($this->rows->rows($id)['catalog']['attempts'] ?? null));
    }

    public function testServerSightingsComeFirstThenTheMostDaysThenTheOldest(): void
    {
        // Days far above any real sighting keep these rows on the first page whatever else waits in the inbox.
        $fewDays = $this->insert(StorageKind::Cookie, ObservationTableRows::PREFIX . 'few', ['days_seen' => 1000005]);
        $server = $this->insert(
            StorageKind::Cookie,
            ObservationTableRows::PREFIX . 'server',
            ['evidence' => 'server', 'days_seen' => 1000000]
        );
        $fewDaysLater = $this->insert(
            StorageKind::Cookie,
            ObservationTableRows::PREFIX . 'later',
            ['days_seen' => 1000005]
        );
        $manyDays = $this->insert(StorageKind::Cookie, ObservationTableRows::PREFIX . 'many', ['days_seen' => 1000009]);
        $due = $this->due();

        $advisors = [LimitedNothingAdvisor::CODE => 3];
        $today = gmdate('Y-m-d');

        $page = $due->page($advisors, $today, [], DueObservationsInterface::MAX_PAGE);

        self::assertSame(
            [$server, $manyDays, $fewDays, $fewDaysLater],
            array_values(array_intersect($page, $this->inserted))
        );
        self::assertSame([], array_values(array_intersect(
            $due->page($advisors, $today, $this->inserted, DueObservationsInterface::MAX_PAGE),
            $this->inserted
        )));
    }

    public function testAPageNeverHoldsMoreThanTheMaximumWhateverTheCallerAsks(): void
    {
        $names = [];
        foreach (range(0, DueObservationsInterface::MAX_PAGE) as $number) {
            $names[] = ObservationTableRows::PREFIX . 'page_' . $number;
        }
        $this->observations->insertWaiting($names, gmdate('Y-m-d'));

        $page = $this->due()->page([LimitedNothingAdvisor::CODE => 3], gmdate('Y-m-d'), [], 10000);

        self::assertCount(DueObservationsInterface::MAX_PAGE, $page);
    }

    public function testASmallLimitReachesEveryObservationAcrossRunsAndNoneTwiceADay(): void
    {
        $ids = [];
        foreach ([4, 3, 2, 1] as $rank) {
            $ids[] = $this->insert(
                StorageKind::Cookie,
                ObservationTableRows::PREFIX . 'fair_' . $rank,
                ['evidence' => 'server', 'days_seen' => 100000 + $rank]
            );
        }
        $advisor = $this->limitedAdvisor();
        $clock = $this->objectManager->create(MovableClock::class);
        self::assertInstanceOf(MovableClock::class, $clock);
        $advising = $this->advising([LimitedNothingAdvisor::CODE => $advisor], $clock);

        $first = $advising->adviseWaiting(2, 60);
        self::assertSame(AdvisingReportInterface::STOPPED_LIMIT, $first->getStoppedBy());
        self::assertSame([$ids[0], $ids[1]], $advisor->asked);

        $advising->adviseWaiting(2, 60);
        self::assertSame([$ids[0], $ids[1], $ids[2], $ids[3]], $advisor->asked);

        $advising->adviseWaiting(1000, 60);
        foreach ($ids as $id) {
            self::assertSame(1, $advisor->timesAsked($id));
        }

        $clock->nextDay();
        $advising->adviseWaiting(2, 60);
        self::assertSame(2, $advisor->timesAsked($ids[0]));
        self::assertSame(2, $advisor->timesAsked($ids[1]));
        self::assertSame(1, $advisor->timesAsked($ids[2]));
    }

    public function testAnAdvisorWithALimitOfThreeIsAskedOnceADayAndNeverAFourthTime(): void
    {
        $id = $this->insert(StorageKind::Cookie, ObservationTableRows::PREFIX . 'limited');
        $advisor = $this->limitedAdvisor();
        $clock = $this->objectManager->create(MovableClock::class);
        self::assertInstanceOf(MovableClock::class, $clock);
        $advising = $this->advising([LimitedNothingAdvisor::CODE => $advisor], $clock);

        for ($day = 0; $day < 5; ++$day) {
            $advising->adviseOne($id);
            $advising->adviseOne($id);
            $clock->nextDay();
        }

        self::assertSame(3, $advisor->timesAsked($id));
        $row = $this->rows->rows($id)[LimitedNothingAdvisor::CODE] ?? [];
        self::assertSame('3', SuggestionTableRows::text($row['attempts'] ?? null));
        self::assertSame('0', SuggestionTableRows::text($row['has_suggestion'] ?? null));
    }

    public function testAnObservationThatIsNotWaitingIsNotAsked(): void
    {
        $id = $this->insert(StorageKind::Cookie, ObservationTableRows::PREFIX . 'ignored', ['status' => 'ignored']);
        $advisor = $this->limitedAdvisor();

        $report = $this->advising([LimitedNothingAdvisor::CODE => $advisor])->adviseOne($id);

        self::assertSame([], $advisor->asked);
        self::assertSame(0, $report->getObservations());
        self::assertSame([], $this->rows->rows($id));
    }

    public function testARunInsideATransactionIsRefusedAndAsksNobody(): void
    {
        $id = $this->insert(StorageKind::Cookie, ObservationTableRows::PREFIX . 'in_transaction');
        $advisor = $this->limitedAdvisor();
        $advising = $this->advising([LimitedNothingAdvisor::CODE => $advisor]);
        $connection = $this->rows->connection();

        $connection->beginTransaction();
        try {
            $advising->adviseOne($id);
            self::fail('The run started inside a transaction.');
        } catch (\LogicException $e) {
            self::assertStringContainsString('transaction', $e->getMessage());
        } finally {
            $connection->rollBack();
        }

        self::assertSame([], $advisor->asked);
    }

    /**
     * Insert an observation for the test and remember it for removal
     *
     * @param StorageKind $kind
     * @param string $name
     * @param array<string, int|string|null> $columns
     * @return int
     */
    private function insert(StorageKind $kind, string $name, array $columns = []): int
    {
        $id = $this->observations->insert($kind, $name, $columns);
        self::assertGreaterThan(0, $id);
        $this->inserted[] = $id;

        return $id;
    }

    /**
     * The run as the container builds it, except that the pool holds only the advisors given, both walks — the due
     * query and the query of observations to decide on again — are kept to the test's observations, so the run
     * decides on nothing of the sandbox's own whatever its settings, and a clock given is the test's
     *
     * @param array<string, ObservationAdvisorInterface> $advisors
     * @param MovableClock|null $clock
     * @return ObservationAdvisingInterface
     */
    private function advising(array $advisors, ?MovableClock $clock = null): ObservationAdvisingInterface
    {
        $clocked = $clock !== null ? ['clock' => $clock] : [];
        $arguments = $clocked + [
            'pool' => $this->objectManager->create(AdvisorPool::class, ['advisors' => $advisors]),
            'due' => $this->objectManager->create(TestDueObservations::class),
            'sweep' => $this->objectManager->create(
                DecisionSweep::class,
                $clocked + ['decidable' => $this->objectManager->create(TestDecidableObservations::class)]
            ),
        ];
        $advising = $this->objectManager->create(
            ObservationAdvising::class,
            ['pass' => $this->objectManager->create(AdvisingPass::class, $arguments)]
        );
        self::assertInstanceOf(ObservationAdvisingInterface::class, $advising);

        return $advising;
    }

    private function due(): DueObservationsInterface
    {
        $due = $this->objectManager->get(DueObservationsInterface::class);
        self::assertInstanceOf(DueObservationsInterface::class, $due);

        return $due;
    }

    private function limitedAdvisor(): LimitedNothingAdvisor
    {
        $advisor = $this->objectManager->create(LimitedNothingAdvisor::class);
        self::assertInstanceOf(LimitedNothingAdvisor::class, $advisor);

        return $advisor;
    }

    private function repository(): SuggestionRepositoryInterface
    {
        $repository = $this->objectManager->get(SuggestionRepositoryInterface::class);
        self::assertInstanceOf(SuggestionRepositoryInterface::class, $repository);

        return $repository;
    }
}
