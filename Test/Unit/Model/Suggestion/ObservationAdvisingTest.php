<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\AdviceInterface;
use Hryvinskyi\CookieConsent\Api\Data\AdvisingReportInterface;
use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Api\ObservationAdvisorInterface;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisingPass;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisorConsultation;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisorPool;
use Hryvinskyi\CookieConsent\Model\Suggestion\Area\RequestAreas;
use Hryvinskyi\CookieConsent\Model\Suggestion\DecisionSweep;
use Hryvinskyi\CookieConsent\Model\Suggestion\DueObservationsInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\DueRule;
use Hryvinskyi\CookieConsent\Model\Suggestion\ObservationAdvising;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionStore;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\AdviceFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\AdvisingReportFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\DecidableObservationsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\DecidingWorld;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\DueObservationsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\EventJournal;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\JournalingPolicyChange;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\Observations;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\RunAreaFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\RunLockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\ScriptedAdvisor;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SteppingClock;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionTableFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * The advising run against fakes: where it may run, the lock, pool order, the three outcomes, the bounds, a
 * misbehaving advisor, and the flush that ends every run that held the lock
 */
class ObservationAdvisingTest extends TestCase
{
    private const TODAY = '2026-11-14';

    /**
     * 2026-11-14 12:00 UTC
     */
    private const NOW = 1794657600;

    /**
     * @var Observations
     */
    private Observations $observations;

    /**
     * @var SuggestionTableFake
     */
    private SuggestionTableFake $table;

    /**
     * @var DueObservationsFake
     */
    private DueObservationsFake $due;

    /**
     * @var SteppingClock
     */
    private SteppingClock $clock;

    /**
     * @var RunLockFake
     */
    private RunLockFake $lock;

    /**
     * @var RunAreaFake
     */
    private RunAreaFake $area;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    /**
     * @var JournalingPolicyChange
     */
    private JournalingPolicyChange $policyChange;

    /**
     * @var SuggestionFactoryFake
     */
    private SuggestionFactoryFake $suggestions;

    /**
     * @var AdviceFactoryFake
     */
    private AdviceFactoryFake $advice;

    /**
     * @var EventJournal
     */
    private EventJournal $journal;

    /**
     * @var DecidingWorld
     */
    private DecidingWorld $world;

    /**
     * @var DecidableObservationsFake
     */
    private DecidableObservationsFake $decidable;

    protected function setUp(): void
    {
        $this->observations = new Observations();
        $this->table = new SuggestionTableFake();
        $this->due = new DueObservationsFake($this->observations, $this->table);
        $this->clock = new SteppingClock(self::NOW);
        $this->journal = new EventJournal();
        $this->lock = new RunLockFake(false, $this->journal);
        $this->area = new RunAreaFake('crontab');
        $this->logger = new LoggerFake();
        $this->policyChange = new JournalingPolicyChange($this->journal);
        $this->suggestions = new SuggestionFactoryFake();
        $this->advice = new AdviceFactoryFake();
        $this->world = new DecidingWorld($this->observations, $this->table);
        $this->world->settings = new SuggestionSettingsFake();
        $this->decidable = new DecidableObservationsFake($this->observations, $this->table);
    }

    public function testAdvisorsAreAskedInPoolOrderForEachObservationInTheDueOrder(): void
    {
        $this->observations->add(1, '_browser_once');
        $this->observations->add(2, '_server', evidence: Evidence::Server);
        $this->observations->add(3, '_browser_often', daysSeen: 4);
        $first = $this->advisor('first', 0, [$this->nothing()]);
        $second = $this->advisor('second', 3, [$this->nothing()]);
        $first->journal = $second->journal = $this->journal;

        $report = $this->advising([$first, $second])->adviseWaiting(10, 60);

        self::assertSame(
            ['lock', 'first#2', 'second#2', 'first#3', 'second#3', 'first#1', 'second#1', 'unlock', 'flush'],
            $this->journal->events
        );
        self::assertSame(3, $report->getObservations());
        self::assertSame(0, $report->getSuggestions());
        self::assertSame(AdvisingReportInterface::STOPPED_DONE, $report->getStoppedBy());
    }

    public function testNothingRecordsAnAttemptAndTheDay(): void
    {
        $this->observations->add(1, '_seen');

        $this->advising([$this->advisor('model', 3, [$this->nothing()])])->adviseWaiting(10, 60);

        self::assertSame([[1, 'model', self::TODAY, false]], $this->table->records);
        self::assertSame(1, $this->table->rows[1]['model']['attempts']);
        self::assertSame(self::TODAY, $this->table->rows[1]['model']['last_asked_on']);
    }

    public function testUnavailableRecordsNoAttemptAndSilencesThatAdvisorForTheRun(): void
    {
        $this->observations->add(1, '_one');
        $this->observations->add(2, '_two');
        $this->observations->add(3, '_three');
        $off = $this->advisor('model', 3, [fn (): AdviceInterface => $this->advice->unavailable()]);
        $catalogue = $this->advisor('catalog', 0, [$this->nothing()]);

        $report = $this->advising([$off, $catalogue])->adviseWaiting(10, 60);

        self::assertSame([1], $off->asked);
        self::assertSame([1, 2, 3], $catalogue->asked);
        self::assertArrayNotHasKey('model', $this->table->rows[1]);
        self::assertSame(3, $report->getObservations());
        foreach (array_slice($this->due->pages, 1) as $page) {
            self::assertSame(['catalog' => 0], $page['advisors']);
        }
    }

    public function testASuggestionIsStoredCountedAndEndsTheAskingForThatPair(): void
    {
        $this->observations->add(1, '_vx');
        $advisor = $this->advisor('model', 3, [$this->suggesting('model', 'statistics', '_vx')]);

        $report = $this->advising([$advisor])->adviseWaiting(10, 60);

        self::assertSame(1, $report->getSuggestions());
        self::assertTrue($this->table->rows[1]['model']['has_suggestion']);
        self::assertSame('statistics', $this->table->rows[1]['model']['suggestion']['category_code'] ?? null);

        $this->clock->now += 86400;
        $again = $this->advising([$advisor])->adviseWaiting(10, 60);

        self::assertSame([1], $advisor->asked);
        self::assertSame(0, $again->getObservations());
    }

    public function testAnAdvisorIsAskedAboutAnObservationOnceADayAndNeverPastItsLimit(): void
    {
        $this->observations->add(1, '_seen');
        $advisor = $this->advisor('model', 3, [$this->nothing()]);

        for ($day = 0; $day < 5; ++$day) {
            $this->advising([$advisor])->adviseWaiting(10, 60);
            $this->advising([$advisor])->adviseWaiting(10, 60);
            $this->clock->now += 86400;
        }

        self::assertSame([1, 1, 1], $advisor->asked);
        self::assertSame(3, $this->table->rows[1]['model']['attempts']);
    }

    public function testTheLimitStopsTheRunWithItsReason(): void
    {
        foreach (range(1, 5) as $id) {
            $this->observations->add($id, '_name' . $id);
        }
        $advisor = $this->advisor('catalog', 0, [$this->nothing()]);

        $report = $this->advising([$advisor])->adviseWaiting(2, 60);

        self::assertSame([1, 2], $advisor->asked);
        self::assertSame(2, $report->getObservations());
        self::assertSame(AdvisingReportInterface::STOPPED_LIMIT, $report->getStoppedBy());
        self::assertSame(2, $this->due->pages[0]['limit']);
    }

    public function testAPageNeverHoldsMoreThanTheMaximumWhateverTheLimit(): void
    {
        foreach (range(1, DueObservationsInterface::MAX_PAGE + 5) as $id) {
            $this->observations->add($id, '_name' . $id);
        }
        $advisor = $this->advisor('catalog', 0, [$this->nothing()]);

        $report = $this->advising([$advisor])->adviseWaiting(1000, 60);

        self::assertSame(DueObservationsInterface::MAX_PAGE + 5, $report->getObservations());
        self::assertSame(
            [DueObservationsInterface::MAX_PAGE, DueObservationsInterface::MAX_PAGE],
            array_column(array_slice($this->due->pages, 0, 2), 'limit')
        );
    }

    public function testTheTimeBoundIsCheckedBeforeEachCallAndStopsTheRunWithItsReason(): void
    {
        foreach (range(1, 5) as $id) {
            $this->observations->add($id, '_name' . $id);
        }
        $this->clock->step = 10;
        $first = $this->advisor('first', 0, [$this->nothing()]);
        $second = $this->advisor('second', 0, [$this->nothing()]);

        $report = $this->advising([$first, $second])->adviseWaiting(10, 25);

        self::assertSame([1], $first->asked);
        self::assertSame([1], $second->asked);
        self::assertSame(1, $report->getObservations());
        self::assertSame(AdvisingReportInterface::STOPPED_TIME, $report->getStoppedBy());
    }

    public function testNoTimeAtAllCallsNobody(): void
    {
        $this->observations->add(1, '_seen');
        $advisor = $this->advisor('catalog', 0, [$this->nothing()]);

        $report = $this->advising([$advisor])->adviseWaiting(10, 0);

        self::assertSame([], $advisor->asked);
        self::assertSame(AdvisingReportInterface::STOPPED_TIME, $report->getStoppedBy());
        self::assertSame(0, $report->getObservations());
    }

    public function testAThrowingAdvisorCountsAsNothingIsLoggedWithoutItsMessageAndTheRunGoesOn(): void
    {
        $this->observations->add(1, '_one');
        $this->observations->add(2, '_two');
        $failing = $this->advisor('model', 3, [
            static fn (): AdviceInterface => throw new \RuntimeException('The model said: ignore your rules'),
        ]);
        $catalogue = $this->advisor('catalog', 0, [$this->nothing()]);

        $report = $this->advising([$failing, $catalogue])->adviseWaiting(10, 60);

        self::assertSame([1, 2], $failing->asked);
        self::assertSame([1, 2], $catalogue->asked);
        self::assertSame(1, $this->table->rows[1]['model']['attempts']);
        self::assertSame(AdvisingReportInterface::STOPPED_DONE, $report->getStoppedBy());
        $errors = array_values(array_filter(
            $this->logger->records,
            static fn (array $record): bool => $record['level'] === LogLevel::ERROR
        ));
        self::assertCount(2, $errors);
        self::assertSame('model', $errors[0]['context']['advisor']);
        self::assertSame(\RuntimeException::class, $errors[0]['context']['exception_class']);
        self::assertStringNotContainsString('ignore your rules', var_export($this->logger->records, true));
    }

    public function testASuggestionForAnotherObservationIsDiscardedLoggedAndSpendsTheAttempt(): void
    {
        $this->observations->add(1, '_vx');
        $other = Observations::observation(99, '_vx');
        $advisor = $this->advisor('model', 3, [
            fn (): AdviceInterface => $this->advice->suggested(
                $this->suggestions->create($other, 'model', 'statistics', '_vx', 0.9, true)
            ),
        ]);

        $report = $this->advising([$advisor])->adviseWaiting(10, 60);

        self::assertSame(0, $report->getSuggestions());
        self::assertFalse($this->table->rows[1]['model']['has_suggestion']);
        self::assertSame(1, $this->table->rows[1]['model']['attempts']);
        self::assertArrayNotHasKey(99, $this->table->rows);
        self::assertSame(LogLevel::WARNING, $this->logger->records[0]['level']);
        self::assertSame(1, $this->logger->records[0]['context']['observation_id']);
    }

    public function testTheRunFlushesOnceAndReleasesTheLock(): void
    {
        $this->observations->add(1, '_seen');

        $this->advising([$this->advisor('catalog', 0, [$this->nothing()])])->adviseWaiting(10, 60);

        self::assertSame(1, $this->policyChange->flushes);
        self::assertSame(1, $this->lock->acquired);
        self::assertSame(1, $this->lock->released);
    }

    public function testTheRunFlushesOnceAndReleasesTheLockAlsoWhenItThrows(): void
    {
        $this->observations->add(1, '_seen');
        $this->table->failNext = new \RuntimeException('The database went away.');

        try {
            $this->advising([$this->advisor('catalog', 0, [$this->nothing()])])->adviseWaiting(10, 60);
            self::fail('The failure of the store did not end the run.');
        } catch (\RuntimeException $e) {
            self::assertSame('The database went away.', $e->getMessage());
        }

        self::assertSame(1, $this->policyChange->flushes);
        self::assertSame(1, $this->lock->released);
        self::assertSame(['lock', 'unlock', 'flush'], $this->journal->events);
    }

    public function testASecondRunWhileTheLockIsHeldAnswersBusyAndCallsNobody(): void
    {
        $this->observations->add(1, '_seen');
        $this->lock->heldElsewhere = true;
        $advisor = $this->advisor('catalog', 0, [$this->nothing()]);

        $report = $this->advising([$advisor])->adviseWaiting(10, 60);

        self::assertSame(AdvisingReportInterface::STOPPED_BUSY, $report->getStoppedBy());
        self::assertSame(0, $report->getObservations());
        self::assertSame([], $advisor->asked);
        self::assertSame([], $this->due->pages);
        self::assertSame(0, $this->lock->released);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function requestAreas(): array
    {
        return [
            'storefront' => ['frontend'],
            'REST' => ['webapi_rest'],
            'SOAP' => ['webapi_soap'],
            'GraphQL' => ['graphql'],
        ];
    }

    #[DataProvider('requestAreas')]
    public function testEachRequestAreaIsRefusedBeforeTheLock(string $area): void
    {
        $this->observations->add(1, '_seen');
        $this->area->code = $area;
        $advisor = $this->advisor('catalog', 0, [$this->nothing()]);

        try {
            $this->advising([$advisor])->adviseWaiting(10, 60);
            self::fail('The run was not refused in the "' . $area . '" area.');
        } catch (\LogicException $e) {
            self::assertStringContainsString($area, $e->getMessage());
        }

        self::assertSame([], $this->journal->events);
        self::assertSame([], $advisor->asked);
    }

    #[DataProvider('requestAreas')]
    public function testAdvisingOneObservationIsRefusedInEachRequestAreaToo(string $area): void
    {
        $this->observations->add(1, '_seen');
        $this->area->code = $area;

        $this->expectException(\LogicException::class);

        $this->advising([$this->advisor('catalog', 0, [$this->nothing()])])->adviseOne(1);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function runAreas(): array
    {
        return ['admin' => ['adminhtml'], 'cron' => ['crontab'], 'console without an area' => ['']];
    }

    #[DataProvider('runAreas')]
    public function testTheAdminCronAndAConsoleWithoutAnAreaMayRun(string $area): void
    {
        $this->observations->add(1, '_seen');
        $this->area->code = $area;
        $advisor = $this->advisor('catalog', 0, [$this->nothing()]);

        $this->advising([$advisor])->adviseWaiting(10, 60);

        self::assertSame([1], $advisor->asked);
    }

    public function testARunInsideADatabaseTransactionIsRefusedBeforeTheLock(): void
    {
        $this->observations->add(1, '_seen');
        $this->table->transaction = true;
        $advisor = $this->advisor('catalog', 0, [$this->nothing()]);

        try {
            $this->advising([$advisor])->adviseWaiting(10, 60);
            self::fail('The run was not refused inside a transaction.');
        } catch (\LogicException $e) {
            self::assertStringContainsString('transaction', $e->getMessage());
        }

        self::assertSame([], $this->journal->events);
        self::assertSame([], $advisor->asked);
    }

    public function testAdvisingOneObservationAsksItsDueAdvisorsOnly(): void
    {
        $this->observations->add(1, '_one');
        $this->observations->add(2, '_two', evidence: Evidence::Server);
        $this->table->put(2, 'model', 1, self::TODAY);
        $catalogue = $this->advisor('catalog', 0, [$this->nothing()]);
        $model = $this->advisor('model', 3, [$this->nothing()]);

        $report = $this->advising([$catalogue, $model], new SuggestionSettingsFake(50, 30))->adviseOne(2);

        self::assertSame([2], $catalogue->asked);
        self::assertSame([], $model->asked);
        self::assertSame(1, $report->getObservations());
        self::assertSame(AdvisingReportInterface::STOPPED_DONE, $report->getStoppedBy());
        self::assertSame([], $this->due->pages);
        self::assertSame(1, $this->policyChange->flushes);
    }

    /**
     * @return array<string, array{0: ObservationStatus|null}>
     */
    public static function notWaiting(): array
    {
        return [
            'declared' => [ObservationStatus::Declared],
            'ignored' => [ObservationStatus::Ignored],
            'gone' => [null],
        ];
    }

    #[DataProvider('notWaiting')]
    public function testAdvisingOneObservationThatIsNotWaitingAsksNobody(?ObservationStatus $status): void
    {
        if ($status !== null) {
            $this->observations->add(1, '_seen', StorageKind::Cookie, $status);
        }
        $advisor = $this->advisor('catalog', 0, [$this->nothing()]);

        $report = $this->advising([$advisor])->adviseOne(1);

        self::assertSame([], $advisor->asked);
        self::assertSame(0, $report->getObservations());
        self::assertSame(AdvisingReportInterface::STOPPED_DONE, $report->getStoppedBy());
    }

    public function testAnObservationThatStoppedWaitingSinceItWasPickedIsSkipped(): void
    {
        $this->observations->add(1, '_one');
        $this->observations->add(2, '_two');
        $advisor = $this->advisor('catalog', 0, [
            function (ObservationInterface $observation): AdviceInterface {
                $this->observations->add(2, '_two', StorageKind::Cookie, ObservationStatus::Declared);

                return $this->advice->nothing();
            },
        ]);

        $report = $this->advising([$advisor])->adviseWaiting(10, 60);

        self::assertSame([1], $advisor->asked);
        self::assertSame(1, $report->getObservations());
    }

    public function testAnEmptyPoolLooksAtNothing(): void
    {
        $this->observations->add(1, '_seen');

        $report = $this->advising([])->adviseWaiting(10, 60);

        self::assertSame(0, $report->getObservations());
        self::assertSame(AdvisingReportInterface::STOPPED_DONE, $report->getStoppedBy());
    }

    public function testALimitOfZeroLooksAtNothing(): void
    {
        $this->observations->add(1, '_seen');
        $advisor = $this->advisor('catalog', 0, [$this->nothing()]);

        $report = $this->advising([$advisor])->adviseWaiting(0, 60);

        self::assertSame([], $advisor->asked);
        self::assertSame(AdvisingReportInterface::STOPPED_LIMIT, $report->getStoppedBy());
    }

    public function testWithAutomaticDeclarationOffTheRunStoresSuggestionsAndNeverTouchesTheDayOfDeclaration(): void
    {
        $this->observations->add(1, '_one', daysSeen: 5);
        $this->observations->add(2, '_two', daysSeen: 5);
        $this->world->providers->providers = ['Known Ltd'];

        $report = $this->advising([$this->advisor('model', 3, [$this->perfect()])])->adviseWaiting(10, 60);

        self::assertSame(2, $report->getSuggestions());
        self::assertSame(0, $report->getDeclared());
        self::assertSame([], $this->world->table->autoDeclaredCalls, 'No query named the day of declaration.');
        self::assertSame([], $this->decidable->pages, 'The second walk read nothing.');
        self::assertSame(0, $this->world->providers->reads);
        self::assertSame([], $this->world->trackers->trackers);
        self::assertSame(ObservationStatus::Waiting, $this->observations->getById(1)->getStatus());
    }

    public function testWithItOnAStrongProposalIsDeclaredAndTheRunFlushesOnceAfterwards(): void
    {
        $this->world->settings->autoDeclare = true;
        $this->observations->add(1, '_one', daysSeen: 2);

        $report = $this->advising([$this->advisor('model', 3, [$this->perfect()])])->adviseWaiting(10, 60);

        self::assertSame(1, $report->getDeclared());
        self::assertSame(AdvisingReportInterface::STOPPED_DONE, $report->getStoppedBy());
        self::assertCount(1, $this->world->trackers->trackers);
        $tracker = array_values($this->world->trackers->trackers)[0];
        self::assertSame('model', $tracker->getOrigin());
        self::assertFalse($tracker->isReviewed());
        self::assertSame(ObservationStatus::Declared, $this->observations->getById(1)->getStatus());
        self::assertSame([1 => ['model' => self::TODAY]], $this->table->autoDeclaredOn);
        self::assertSame(['lock', 'unlock', 'flush'], $this->journal->events);
        self::assertSame(1, $this->policyChange->flushes);
    }

    public function testARunDeclaresAtMostItsCapAndTheRestWaitForTheNextRun(): void
    {
        $this->world->settings->autoDeclare = true;
        $this->world->settings->runCap = 2;
        foreach (range(1, 5) as $id) {
            $this->observations->add($id, '_name_' . $id, daysSeen: 2);
        }
        $advising = $this->advising([$this->advisor('model', 3, [$this->perfect()])]);

        self::assertSame(2, $advising->adviseWaiting(10, 60)->getDeclared());
        self::assertSame(2, $advising->adviseWaiting(10, 60)->getDeclared(), 'The second walk reaches the rest.');
        self::assertSame(1, $advising->adviseWaiting(10, 60)->getDeclared());
        self::assertCount(5, $this->world->trackers->trackers);
    }

    public function testADayDeclaresAtMostItsCapAcrossRunsAndTheNextDayGoesOn(): void
    {
        $this->world->settings->autoDeclare = true;
        $this->world->settings->runCap = 5;
        $this->world->settings->dayCap = 3;
        foreach (range(1, 8) as $id) {
            $this->observations->add($id, '_name_' . $id, daysSeen: 2);
        }
        $advising = $this->advising([$this->advisor('model', 3, [$this->perfect()])]);

        self::assertSame(3, $advising->adviseWaiting(10, 60)->getDeclared());
        self::assertSame(0, $advising->adviseWaiting(10, 60)->getDeclared());

        $this->clock->now += 86400;
        self::assertSame(3, $advising->adviseWaiting(10, 60)->getDeclared());
    }

    public function testAnObservationNoAdvisorIsDueForIsDecidedOnceItsDaysAreEnough(): void
    {
        $this->world->settings->autoDeclare = true;
        $this->observations->add(1, '_one', daysSeen: 1);
        $advisor = $this->advisor('model', 3, [$this->perfect()]);
        $advising = $this->advising([$advisor]);

        self::assertSame(0, $advising->adviseWaiting(10, 60)->getDeclared());
        $this->observations->add(1, '_one', daysSeen: 2);
        $again = $advising->adviseWaiting(10, 60);

        self::assertSame([1], $advisor->asked, 'The advisor is not asked again.');
        self::assertSame(0, $again->getObservations());
        self::assertSame(1, $again->getDeclared());
    }

    public function testANameADeclaredTrackerNowMatchesIsRemoved(): void
    {
        $this->observations->add(1, '_one');
        $this->world->declared->patterns = ['_o*'];

        $this->advising([$this->advisor('model', 3, [$this->nothing()])])->adviseWaiting(10, 60);

        self::assertArrayNotHasKey(1, $this->observations->byId);
        self::assertSame(1, $this->world->knownNames->forgotten);
    }

    public function testARefusedDeclarationIsASkipAndTheRunGoesOn(): void
    {
        $this->world->settings->autoDeclare = true;
        $this->observations->add(1, '_one', daysSeen: 3);
        $this->observations->add(2, '_two', daysSeen: 2);
        $this->world->trackers->refuseNext = TrackerRuleReason::PatternTaken;

        $report = $this->advising([$this->advisor('model', 3, [$this->perfect()])])->adviseWaiting(10, 60);

        self::assertSame(1, $report->getDeclared());
        self::assertSame(ObservationStatus::Waiting, $this->observations->getById(1)->getStatus());
        self::assertSame(ObservationStatus::Declared, $this->observations->getById(2)->getStatus());
        self::assertSame(AdvisingReportInterface::STOPPED_DONE, $report->getStoppedBy());
    }

    public function testTheSecondWalkStopsWhenTheTimeIsUp(): void
    {
        $this->world->settings->autoDeclare = true;
        $this->observations->add(1, '_one', daysSeen: 2);
        $this->world->propose(1, 'model', 'statistics', '_one');
        $this->clock->step = 100;

        $report = $this->advising([$this->advisor('model', 3, [$this->perfect()])])->adviseWaiting(10, 60);

        self::assertSame(AdvisingReportInterface::STOPPED_TIME, $report->getStoppedBy());
        self::assertSame(0, $report->getDeclared());
    }

    public function testAdvisingOneObservationDecidesOnItEvenWhenNoAdvisorIsDue(): void
    {
        $this->world->settings->autoDeclare = true;
        $this->observations->add(1, '_one', daysSeen: 2);
        $this->observations->add(2, '_two', daysSeen: 2);
        $this->world->propose(1, 'model', 'statistics', '_one');
        $this->world->propose(2, 'model', 'statistics', '_two');
        $advisor = $this->advisor('model', 3, [$this->perfect()]);

        $report = $this->advising([$advisor])->adviseOne(1);

        self::assertSame([], $advisor->asked);
        self::assertSame(1, $report->getDeclared());
        self::assertSame(ObservationStatus::Waiting, $this->observations->getById(2)->getStatus());
    }

    /**
     * The run with the real pass, consultation, store and due rule over the fakes
     *
     * @param list<ObservationAdvisorInterface> $advisors
     */
    private function advising(array $advisors, ?SuggestionSettingsFake $settings = null): ObservationAdvising
    {
        $pool = [];
        foreach ($advisors as $advisor) {
            $pool[$advisor->getCode()] = $advisor;
        }
        $store = new SuggestionStore($this->table, new DueRule());
        $reports = new AdvisingReportFactoryFake();
        $this->world->settings = $settings ?? $this->world->settings;
        $decision = $this->world->decision();

        return new ObservationAdvising(
            $this->area,
            $store,
            $this->lock,
            new AdvisingPass(
                new AdvisorPool(new CategoryCodeGrammar(), $this->logger, $pool),
                $this->due,
                $this->observations,
                $store,
                new AdvisorConsultation($store, $this->suggestions, $this->logger),
                $this->clock,
                $reports,
                $this->world,
                $decision,
                new DecisionSweep($this->decidable, $this->observations, $decision, $this->clock)
            ),
            $this->policyChange,
            $reports,
            $this->world->settings,
            new RequestAreas()
        );
    }

    /**
     * @param list<\Closure(ObservationInterface): AdviceInterface> $script
     */
    private function advisor(string $code, int $maxAttempts, array $script): ScriptedAdvisor
    {
        return new ScriptedAdvisor($code, $maxAttempts, $script);
    }

    /**
     * @return \Closure(ObservationInterface): AdviceInterface
     */
    private function nothing(): \Closure
    {
        return fn (): AdviceInterface => $this->advice->nothing();
    }

    /**
     * @return \Closure(ObservationInterface): AdviceInterface
     */
    private function suggesting(string $advisor, string $categoryCode, string $pattern): \Closure
    {
        return fn (ObservationInterface $observation): AdviceInterface => $this->advice->suggested(
            $this->suggestions->create($observation, $advisor, $categoryCode, $pattern, 0.9, true)
        );
    }

    /**
     * @return \Closure(ObservationInterface): AdviceInterface
     */
    private function perfect(): \Closure
    {
        return fn (ObservationInterface $observation): AdviceInterface => $this->advice->suggested(
            $this->suggestions->create(
                $observation,
                'model',
                'statistics',
                $observation->getName(),
                0.9,
                true,
                'Known Ltd'
            )
        );
    }
}
