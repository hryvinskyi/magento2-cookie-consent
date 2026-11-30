<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\AdvisingReportInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\ObservationAdvisingInterface;
use Hryvinskyi\CookieConsent\Api\ObservationRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionFactoryInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Config\SuggestionSettings;
use Hryvinskyi\CookieConsent\Model\PolicyChange\PolicyChange;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisingPass;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisorPool;
use Hryvinskyi\CookieConsent\Model\Suggestion\DecisionSweep;
use Hryvinskyi\CookieConsent\Model\Suggestion\ObservationAdvising;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionDecision;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionDeclarer;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionReview;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionStoreInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\TrackerUndo;
use Hryvinskyi\CookieConsent\Model\Suggestion\Verdict\CloseVerdictAction;
use Hryvinskyi\CookieConsent\Model\Suggestion\Verdict\DeclareVerdictAction;
use Hryvinskyi\CookieConsent\Model\Suggestion\Verdict\WaitVerdictAction;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerRepository;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RecordingStep;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\DecidingTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\MovableClock;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\ScriptedProposalAdvisor;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\SuggestionTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\TestDecidableObservations;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\TestDueObservations;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Automatic declaration through the real container and database: what it declares and what waits, a flood of one
 * day's names, the caps, undo and a person's acceptance, two runs on one name, and a tracker typed by hand while
 * a run decides
 *
 * The run is built from the container's own classes, with three things of the test's: an advisor that answers from
 * a script; the due and decidable queries kept to the test's observations, so the sandbox's own are neither
 * declared nor removed; and a policy change whose two steps — cleaning the caches, storing the snapshots — are
 * recording stand-ins, so the sandbox's caches and snapshots stay as they were while the test sees each step run.
 *
 * Declaring runs in transactions of its own and the run refuses to start inside one, so these tests run without
 * the isolating transaction and remove what they made in every case: the observations by the test prefix (their
 * suggestion rows go with them), every tracker whose pattern starts with a test prefix, and the test advisor's
 * rows. A known provider is the one a reviewed test tracker carries.
 */
#[DbIsolation(false)]
class AutomaticDeclarationTest extends TestCase
{
    private const KNOWN = 'Cc Sug Test Provider';
    private const UNKNOWN = 'Cc Sug Nobody Knows';

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var ObservationTableRows
     */
    private ObservationTableRows $observations;

    /**
     * @var DecidingTableRows
     */
    private DecidingTableRows $rows;

    /**
     * @var SuggestionTableRows
     */
    private SuggestionTableRows $suggestionRows;

    /**
     * @var RecordingStep
     */
    private RecordingStep $cleaned;

    /**
     * @var RecordingStep
     */
    private RecordingStep $stored;

    /**
     * @var PolicyChange
     */
    private PolicyChange $policyChange;

    /**
     * @var ScriptedProposalAdvisor
     */
    private ScriptedProposalAdvisor $advisor;

    /**
     * @var MovableClock
     */
    private MovableClock $clock;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->observations = $this->make(ObservationTableRows::class);
        $this->rows = $this->make(DecidingTableRows::class);
        $this->suggestionRows = $this->make(SuggestionTableRows::class);
        $this->cleaned = new RecordingStep();
        $this->stored = new RecordingStep();
        $this->policyChange = $this->make(
            PolicyChange::class,
            ['steps' => ['clean_caches' => $this->cleaned, 'ensure_snapshots' => $this->stored]]
        );
        $this->advisor = $this->make(ScriptedProposalAdvisor::class);
        $this->clock = $this->make(MovableClock::class);
        $this->cleanUp();
        $this->rows->insertReviewedTracker(SuggestionTableRows::TRACKER_PREFIX . 'known', self::KNOWN);
    }

    protected function tearDown(): void
    {
        $this->cleanUp();
    }

    #[Config(SuggestionSettings::XML_PATH_AUTO_DECLARE, '0')]
    public function testWithAutomaticDeclarationOffARunStoresSuggestionsAndDeclaresNothing(): void
    {
        $id = $this->insert('off', ['days_seen' => 5]);
        $this->advisor->propose($id, 'statistics', 1.0, self::KNOWN);

        $report = $this->advising()->adviseWaiting(50, 60);

        self::assertSame(1, $report->getSuggestions());
        self::assertSame(0, $report->getDeclared());
        self::assertSame('waiting', $this->statusOf($id));
        self::assertSame(0, $this->rows->cookieTrackers($this->nameOf('off')));
        self::assertSame([], $this->cleaned->calls);
    }

    #[Config(SuggestionSettings::XML_PATH_AUTO_DECLARE, '1')]
    public function testAStrongProposalIsDeclaredNotReviewedAndTheRunCleansAndStoresOnce(): void
    {
        $id = $this->insert('strong', ['days_seen' => 2]);
        $other = $this->insert('strong_too', ['days_seen' => 3]);
        $this->advisor->propose($id, 'statistics', 0.9, self::KNOWN);
        $this->advisor->propose($other, 'marketing', 0.95, self::KNOWN);

        $report = $this->advising()->adviseWaiting(50, 60);

        self::assertSame(2, $report->getDeclared());
        $observation = $this->rows->observation($id) ?? [];
        self::assertSame('declared', $observation['status'] ?? null);
        $tracker = $this->rows->tracker((int) SuggestionTableRows::text($observation['tracker_id'] ?? null)) ?? [];
        self::assertSame($this->nameOf('strong'), $tracker['pattern'] ?? null);
        self::assertSame(ScriptedProposalAdvisor::CODE, $tracker['origin'] ?? null);
        self::assertSame('0.900', SuggestionTableRows::text($tracker['confidence'] ?? null));
        self::assertSame('0', SuggestionTableRows::text($tracker['is_reviewed'] ?? null));
        self::assertSame('statistics', $tracker['category_code'] ?? null);
        self::assertSame(gmdate('Y-m-d'), $this->rows->autoDeclaredOn($id, ScriptedProposalAdvisor::CODE));
        self::assertSame('', $observation['decided_by'] ?? null, 'The run is no person: no name is stamped.');
        self::assertNotNull($observation['decided_at'] ?? null, 'The run stamps when it declared.');
        self::assertCount(1, $this->cleaned->calls, 'The caches were cleaned once for the run.');
        self::assertCount(1, $this->stored->calls, 'The snapshots were stored once for the run.');
        self::assertNotSame([], $this->stored->calls[0]);
    }

    #[Config(SuggestionSettings::XML_PATH_AUTO_DECLARE, '1')]
    public function testEachOfTheseWaitsAndStaysWaitingOnTheNextRun(): void
    {
        $essential = $this->insert('essential', ['days_seen' => 9]);
        $wildcard = $this->insert('wildcard', ['days_seen' => 9]);
        $unknown = $this->insert('unknown', ['days_seen' => 9]);
        $oneDay = $this->insert('one_day', ['days_seen' => 1]);
        $barred = $this->insert('barred', ['days_seen' => 9, 'is_auto_barred' => 1]);
        $this->advisor->propose($essential, 'necessary', 1.0, self::KNOWN);
        $this->advisor->propose($wildcard, 'statistics', 1.0, self::KNOWN, ObservationTableRows::PREFIX . 'wild*');
        $this->advisor->propose($unknown, 'statistics', 1.0, self::UNKNOWN);
        $this->advisor->propose($oneDay, 'statistics', 1.0, self::KNOWN);
        $this->advisor->propose($barred, 'statistics', 1.0, self::KNOWN);
        $advising = $this->advising();

        $first = $advising->adviseWaiting(50, 60);
        $second = $advising->adviseWaiting(50, 60);

        self::assertSame(5, $first->getSuggestions());
        self::assertSame(0, $first->getDeclared());
        self::assertSame(0, $second->getDeclared());
        $review = $this->review();
        $expected = [
            $essential => 'essential',
            $wildcard => 'wildcard',
            $unknown => 'provider_unknown',
            $oneDay => 'too_few_days',
            $barred => 'barred',
        ];
        foreach ($expected as $id => $reason) {
            self::assertSame('waiting', $this->statusOf($id));
            self::assertSame($reason, $review->explain($id));
        }
        self::assertSame([], $this->cleaned->calls);
    }

    #[Config(SuggestionSettings::XML_PATH_AUTO_DECLARE, '1')]
    public function testAFloodOfOneDaysBrowserNamesDeclaresNothingThatDay(): void
    {
        $this->flood(200);
        $this->advisor->proposeForEveryOther('statistics', 1.0, self::KNOWN);

        $report = $this->advising()->adviseWaiting(1000, 300);

        self::assertSame(200, $report->getSuggestions());
        self::assertSame(0, $report->getDeclared());
        self::assertSame(0, $this->rows->autoDeclaredCountOn(gmdate('Y-m-d')));
    }

    #[Config(SuggestionSettings::XML_PATH_AUTO_DECLARE, '1')]
    #[Config(SuggestionSettings::XML_PATH_MIN_DAYS, '1')]
    #[Config(SuggestionSettings::XML_PATH_RUN_CAP, '5')]
    #[Config(SuggestionSettings::XML_PATH_DAY_CAP, '12')]
    public function testWithAMinimumOfOneDayAFloodIsDeclaredAtMostTheRunCapARunAndTheDayCapADay(): void
    {
        $this->flood(200);
        $this->advisor->proposeForEveryOther('statistics', 1.0, self::KNOWN);
        $advising = $this->advising();
        $today = gmdate('Y-m-d', $this->clock->now()->getTimestamp());

        $declared = [];
        foreach (range(1, 4) as $run) {
            $declared[] = $advising->adviseWaiting(1000, 300)->getDeclared();
        }

        self::assertSame([5, 5, 2, 0], $declared);
        self::assertSame(12, $this->rows->autoDeclaredCountOn($today));

        $this->clock->nextDay();
        self::assertSame(5, $advising->adviseWaiting(1000, 300)->getDeclared());
        self::assertSame(5, $this->rows->autoDeclaredCountOn(gmdate('Y-m-d', $this->clock->now()->getTimestamp())));
    }

    #[Config(SuggestionSettings::XML_PATH_AUTO_DECLARE, '1')]
    public function testUndoRemovesTheTrackerTheObservationWaitsAgainForGoodAndTheDayStillCountsIt(): void
    {
        $id = $this->insert('undone', ['days_seen' => 2]);
        $this->advisor->propose($id, 'statistics', 0.9, self::KNOWN);
        $advising = $this->advising();
        self::assertSame(1, $advising->adviseWaiting(50, 60)->getDeclared());
        $trackerId = (int) SuggestionTableRows::text(($this->rows->observation($id) ?? [])['tracker_id'] ?? null);

        $this->review()->undo($trackerId);

        self::assertNull($this->rows->tracker($trackerId));
        $observation = $this->rows->observation($id) ?? [];
        self::assertSame('waiting', $observation['status'] ?? null);
        self::assertSame('1', SuggestionTableRows::text($observation['is_auto_barred'] ?? null));
        self::assertNull($observation['tracker_id'] ?? null);
        self::assertNull($observation['decided_at'] ?? null, 'An undone observation waits without a stamp.');
        self::assertSame('', $observation['decided_by'] ?? null);
        self::assertSame(0, $advising->adviseWaiting(50, 60)->getDeclared());
        self::assertSame('waiting', $this->statusOf($id));
        self::assertSame(gmdate('Y-m-d'), $this->rows->autoDeclaredOn($id, ScriptedProposalAdvisor::CODE));
        self::assertSame('barred', $this->review()->explain($id));
    }

    #[Config(SuggestionSettings::XML_PATH_AUTO_DECLARE, '1')]
    public function testAPersonAcceptsAProposalIntoTheEssentialCategoryAndTheTrackerIsReviewed(): void
    {
        $id = $this->insert('accepted', ['days_seen' => 1]);
        $this->advisor->propose($id, 'necessary', 0.6, self::UNKNOWN);
        $this->advising()->adviseOne($id);
        self::assertSame('waiting', $this->statusOf($id));

        $tracker = $this->review()->accept($id, ScriptedProposalAdvisor::CODE);

        self::assertTrue($tracker->isReviewed());
        self::assertSame('necessary', $tracker->getCategoryCode());
        self::assertSame(ScriptedProposalAdvisor::CODE, $tracker->getOrigin());
        $observation = $this->rows->observation($id) ?? [];
        self::assertSame('declared', $observation['status'] ?? null);
        self::assertSame((string) $tracker->getId(), SuggestionTableRows::text($observation['tracker_id'] ?? null));
        self::assertNull($this->rows->autoDeclaredOn($id, ScriptedProposalAdvisor::CODE));
    }

    #[Config(SuggestionSettings::XML_PATH_AUTO_DECLARE, '1')]
    public function testTwoDeclarationsOfOneNameStartedTogetherDeclareItOnce(): void
    {
        $id = $this->insert('twice', ['days_seen' => 2]);
        $observation = $this->observation($id);
        $suggestions = $this->make(SuggestionFactoryInterface::class);
        $store = $this->make(SuggestionStoreInterface::class);
        $exact = $suggestions->create(
            $observation,
            ScriptedProposalAdvisor::CODE,
            'statistics',
            $this->nameOf('twice'),
            0.9,
            true,
            self::KNOWN
        );
        $store->record($id, ScriptedProposalAdvisor::CODE, gmdate('Y-m-d'), $exact);
        $wider = $suggestions->create(
            $observation,
            ScriptedProposalAdvisor::CODE,
            'statistics',
            ObservationTableRows::PREFIX . 'tw*',
            0.9,
            true,
            self::KNOWN
        );
        $declarer = $this->declarer();

        $first = $declarer->declareAutomatically($observation, $exact, gmdate('Y-m-d'));
        $second = $declarer->declareAutomatically($observation, $wider, gmdate('Y-m-d'));
        $third = $declarer->declareAutomatically($observation, $exact, gmdate('Y-m-d'));

        self::assertNotNull($first);
        self::assertNull($second, 'The observation stopped waiting: the database refused the second.');
        self::assertNull($third, 'The pattern is taken.');
        self::assertSame(0, $this->rows->cookieTrackers(ObservationTableRows::PREFIX . 'tw*'));
        self::assertSame(1, $this->rows->cookieTrackers($this->nameOf('twice')));
        self::assertSame(
            (string) $first->getId(),
            SuggestionTableRows::text(($this->rows->observation($id) ?? [])['tracker_id'] ?? null)
        );
        self::assertSame(0, $this->advising()->adviseOne($id)->getDeclared());
    }

    #[Config(SuggestionSettings::XML_PATH_AUTO_DECLARE, '1')]
    public function testATrackerTypedByHandWhileTheRunDecidesMakesThatObservationASkipAndTheRunCompletes(): void
    {
        $first = $this->insert('first', ['days_seen' => 9, 'evidence' => 'server']);
        $typed = $this->insert('typed', ['days_seen' => 2]);
        $this->advisor->propose($first, 'necessary', 1.0, self::KNOWN);
        $this->advisor->propose($typed, 'statistics', 1.0, self::KNOWN);
        $this->advisor->before($typed, function (): void {
            $this->rows->insertReviewedTracker($this->nameOf('typed'), self::KNOWN);
        });

        $report = $this->advising()->adviseWaiting(50, 60);

        self::assertSame(AdvisingReportInterface::STOPPED_DONE, $report->getStoppedBy());
        self::assertSame(2, $report->getObservations());
        self::assertSame(0, $report->getDeclared());
        self::assertSame('waiting', $this->statusOf($typed));
        self::assertSame(1, $this->rows->cookieTrackers($this->nameOf('typed')));
        self::assertSame('close', $this->review()->explain($typed));
    }

    /**
     * Insert a waiting cookie observation named with the test prefix
     *
     * @param string $suffix
     * @param array<string, int|string|null> $columns
     * @return int
     */
    private function insert(string $suffix, array $columns = []): int
    {
        $id = $this->observations->insert(StorageKind::Cookie, $this->nameOf($suffix), $columns);
        self::assertGreaterThan(0, $id);

        return $id;
    }

    /**
     * Store this many waiting browser names reported on one day, today
     *
     * @param int $count
     * @return void
     */
    private function flood(int $count): void
    {
        $names = [];
        foreach (range(1, $count) as $number) {
            $names[] = $this->nameOf('flood_' . $number);
        }
        $this->observations->insertWaiting($names, gmdate('Y-m-d'));
        self::assertCount($count, $this->rows->idsNamed($this->nameOf('flood_')));
    }

    private function nameOf(string $suffix): string
    {
        return ObservationTableRows::PREFIX . $suffix;
    }

    private function statusOf(int $id): ?string
    {
        $status = ($this->rows->observation($id) ?? [])['status'] ?? null;

        return is_string($status) ? $status : null;
    }

    private function observation(int $id): ObservationInterface
    {
        return $this->make(ObservationRepositoryInterface::class)->getById($id);
    }

    /**
     * The tracker repository whose announcements go to the test's policy change
     */
    private function trackers(): TrackerRepository
    {
        return $this->make(TrackerRepository::class, ['policyChange' => $this->policyChange]);
    }

    private function declarer(): SuggestionDeclarer
    {
        return $this->make(SuggestionDeclarer::class, ['trackers' => $this->trackers()]);
    }

    /**
     * The advising run as the container builds it, with the test's advisor, clock, queries and policy change
     */
    private function advising(): ObservationAdvisingInterface
    {
        $decision = $this->make(SuggestionDecision::class, [
            'actions' => [
                'declare' => $this->make(DeclareVerdictAction::class, ['declarer' => $this->declarer()]),
                'close' => $this->make(CloseVerdictAction::class),
                'wait' => $this->make(WaitVerdictAction::class),
            ],
        ]);
        $sweep = $this->make(DecisionSweep::class, [
            'decidable' => $this->make(TestDecidableObservations::class),
            'decision' => $decision,
            'clock' => $this->clock,
        ]);
        $pass = $this->make(AdvisingPass::class, [
            'pool' => $this->make(
                AdvisorPool::class,
                ['advisors' => [ScriptedProposalAdvisor::CODE => $this->advisor]]
            ),
            'due' => $this->make(TestDueObservations::class),
            'clock' => $this->clock,
            'decision' => $decision,
            'sweep' => $sweep,
        ]);

        return $this->make(ObservationAdvising::class, ['pass' => $pass, 'policyChange' => $this->policyChange]);
    }

    /**
     * A person's acts, as the container builds them, writing through the test's tracker repository
     */
    private function review(): SuggestionReview
    {
        $trackers = $this->trackers();

        return $this->make(SuggestionReview::class, [
            'declarer' => $this->make(SuggestionDeclarer::class, ['trackers' => $trackers]),
            'trackerUndo' => $this->make(TrackerUndo::class, ['trackers' => $trackers]),
        ]);
    }

    /**
     * Remove what the tests made, every step whatever the others do
     *
     * @return void
     */
    private function cleanUp(): void
    {
        SuggestionTableRows::inEveryCase([
            fn () => $this->observations->removeTestRows(),
            fn () => $this->rows->removeTrackersStartingWith(ObservationTableRows::PREFIX),
            fn () => $this->rows->removeTrackersStartingWith(SuggestionTableRows::TRACKER_PREFIX),
            fn () => $this->suggestionRows->removeAdvisorRows(ScriptedProposalAdvisor::CODE),
        ]);
    }

    /**
     * An object of the class from the container, new, with these arguments
     *
     * @template T of object
     * @param class-string<T> $class
     * @param array<string, mixed> $arguments
     * @return T
     */
    private function make(string $class, array $arguments = []): object
    {
        $object = $this->objectManager->create($class, $arguments);
        self::assertInstanceOf($class, $object);

        return $object;
    }
}
