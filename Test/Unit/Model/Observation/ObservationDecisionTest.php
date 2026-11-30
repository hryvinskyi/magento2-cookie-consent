<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\DeclareOutcomeInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclareResult;
use Hryvinskyi\CookieConsent\Api\Data\ObservationDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\ObservationDraftFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Observation\DecisionStamp;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\ObservationDraft;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\ReviewMarking;
use Hryvinskyi\CookieConsent\Model\Observation\DeclarationChecks;
use Hryvinskyi\CookieConsent\Model\Observation\KnownNames;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationDecision;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationInbox;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentCacheFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerMatcherFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Decision\Fake\DeclareOutcomeFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Decision\Fake\RecordingSuggestionReview;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Decision\Fake\ScriptedDraftDeclaration;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\DecisionStampFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\DeclaredTrackersFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ObservationRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ObservationTableFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\TrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\TrackerRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;
use Magento\Framework\Exception\CouldNotSaveException;
use PHPUnit\Framework\TestCase;

/**
 * A person's decisions: each stamped with the person and now, several declarations carrying on past one that is
 * refused or fails, ignoring several, restoring, undoing and reviewing
 */
class ObservationDecisionTest extends TestCase
{
    private const NOW = 1794571200;

    /**
     * @var ObservationTableFake
     */
    private ObservationTableFake $table;

    /**
     * @var TrackerRepositoryFake
     */
    private TrackerRepositoryFake $trackers;

    /**
     * @var ConsentCacheFake
     */
    private ConsentCacheFake $cache;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    /**
     * @var ScriptedDraftDeclaration
     */
    private ScriptedDraftDeclaration $declaration;

    /**
     * @var RecordingSuggestionReview
     */
    private RecordingSuggestionReview $review;

    protected function setUp(): void
    {
        $this->table = new ObservationTableFake();
        $this->trackers = new TrackerRepositoryFake($this->table);
        $this->cache = new ConsentCacheFake();
        $this->logger = new LoggerFake();
        $this->declaration = new ScriptedDraftDeclaration();
        $this->review = new RecordingSuggestionReview();
    }

    public function testADeclarationIsStampedWithThePersonAndNow(): void
    {
        $this->declaration->script[7] = DeclareResult::Declared;
        $draft = new ObservationDraft('statistics');

        $outcome = $this->decision()->declare(7, $draft, 'jane.admin');

        self::assertSame(DeclareResult::Declared, $outcome->getResult());
        self::assertCount(1, $this->declaration->declared);
        [$id, $given, $stamp] = $this->declaration->declared[0];
        self::assertSame(7, $id);
        self::assertSame($draft, $given);
        self::assertSame('jane.admin', $stamp->getActor());
        self::assertSame(self::NOW, $stamp->getDecidedAt());
    }

    public function testAPersonsActWithoutANameIsRefusedBeforeAnythingHappens(): void
    {
        $id = $this->table->seed(StorageKind::Cookie, '_waiting');
        $decision = $this->decision();

        foreach ([
            fn () => $decision->declare($id, new ObservationDraft('statistics'), ''),
            fn () => $decision->declareMany([$id], 'statistics', ''),
            fn () => $decision->ignore([$id], ''),
            fn () => $decision->markReviewed(1, ''),
        ] as $act) {
            try {
                $act();
                self::fail('An act without a name was taken.');
            } catch (\InvalidArgumentException) {
                self::assertSame([], $this->declaration->declared);
            }
        }
        self::assertSame(ObservationStatus::Waiting->value, $this->table->rows[$id]['status']);
        self::assertSame(0, $this->table->writes);
    }

    public function testSeveralDeclarationsCarryOnPastARefusalAndAFailure(): void
    {
        $this->declaration->script = [
            1 => DeclareResult::Declared,
            2 => DeclareResult::NotWaiting,
            3 => new CouldNotSaveException(__('Not stored.'), new \RuntimeException('_secret')),
            4 => DeclareResult::Declared,
        ];

        $outcomes = $this->decision()->declareMany([1, 2, 3, 4], 'marketing', 'jane.admin');

        self::assertSame(
            [DeclareResult::Declared, DeclareResult::NotWaiting, DeclareResult::Failed, DeclareResult::Declared],
            array_map(static fn (DeclareOutcomeInterface $outcome): DeclareResult => $outcome->getResult(), $outcomes)
        );
        self::assertSame(
            [1, 2, 3, 4],
            array_map(static fn (array $call): int => $call[0], $this->declaration->declared)
        );
        foreach ($this->declaration->declared as [, $draft, $stamp]) {
            self::assertSame('marketing', $draft->getCategoryCode());
            self::assertSame('', $draft->getPattern(), 'Each is declared exactly by its observed name.');
            self::assertFalse($draft->holdsBackHost(), 'Several at once never create a rule.');
            self::assertSame('jane.admin', $stamp->getActor());
        }
        self::assertCount(1, $this->logger->records);
        self::assertSame(3, $this->logger->records[0]['context']['observation_id']);
        self::assertSame(\RuntimeException::class, $this->logger->records[0]['context']['failure']);
        self::assertStringNotContainsString('_secret', json_encode($this->logger->records, JSON_THROW_ON_ERROR));
    }

    public function testIgnoringSeveralStampsEachWaitingOnePassesOverTheRestAndForgetsTheNamesOnce(): void
    {
        $first = $this->table->seed(StorageKind::Cookie, '_first');
        $second = $this->table->seed(StorageKind::Cookie, '_second');
        $declared = $this->table->seed(StorageKind::Cookie, '_declared', [
            'status' => ObservationStatus::Declared->value,
        ]);

        $ignored = $this->decision()->ignore([$first, $second, $declared, 404], 'jane.admin');

        self::assertSame(2, $ignored);
        self::assertSame(ObservationStatus::Ignored->value, $this->table->rows[$first]['status']);
        self::assertTrue($this->table->rows[$second]['is_auto_barred']);
        self::assertSame('jane.admin', $this->table->stamps[$first]->getActor());
        self::assertSame(self::NOW, $this->table->stamps[$second]->getDecidedAt());
        self::assertArrayNotHasKey($declared, $this->table->stamps);
        self::assertSame(ObservationStatus::Declared->value, $this->table->rows[$declared]['status']);
        self::assertCount(1, $this->cache->cleaned);
    }

    public function testIgnoringNothingThatWaitsForgetsNothing(): void
    {
        self::assertSame(0, $this->decision()->ignore([404], 'jane.admin'));
        self::assertSame([], $this->cache->cleaned);
    }

    public function testRestoringPutsTheRowBackToWaitingWithoutItsStamp(): void
    {
        $id = $this->table->seed(StorageKind::Cookie, '_noise');
        $decision = $this->decision();
        $decision->ignore([$id], 'jane.admin');

        $decision->restore($id);

        self::assertSame(ObservationStatus::Waiting->value, $this->table->rows[$id]['status']);
        self::assertTrue($this->table->rows[$id]['is_auto_barred'], 'The bar stays.');
        self::assertArrayNotHasKey($id, $this->table->stamps);
    }

    public function testUndoingGoesThroughTheSuggestionReview(): void
    {
        $this->decision()->undo(55);

        self::assertSame([55], $this->review->undone);
    }

    public function testMarkingAsReviewedSavesTheTrackerAndStampsItsObservationInOneTransaction(): void
    {
        $tracker = $this->trackers->hold(new TrackerFake('_auto', reviewed: false, origin: 'catalog'));
        $trackerId = (int) $tracker->getId();
        $id = $this->table->seed(StorageKind::Cookie, '_auto', [
            'status' => ObservationStatus::Declared->value,
            'tracker_id' => $trackerId,
        ]);
        $this->table->stamps[$id] = new DecisionStamp('', 1);

        $this->decision()->markReviewed($trackerId, 'jane.admin');

        self::assertTrue($this->trackers->getById($trackerId)->isReviewed());
        self::assertSame([true], $this->trackers->savedInTransaction);
        self::assertSame(['open', 'commit'], $this->table->transactions);
        self::assertSame('jane.admin', $this->table->stamps[$id]->getActor());
        self::assertSame(self::NOW, $this->table->stamps[$id]->getDecidedAt());
        self::assertSame(ObservationStatus::Declared->value, $this->table->rows[$id]['status'], 'The row stays.');
    }

    public function testATrackerAlreadyReviewedIsLeftAsItIs(): void
    {
        $tracker = $this->trackers->hold(new TrackerFake('_reviewed'));

        $this->decision()->markReviewed((int) $tracker->getId(), 'jane.admin');

        self::assertSame([], $this->trackers->savedInTransaction);
        self::assertSame([], $this->table->transactions);
    }

    private function decision(): ObservationDecision
    {
        $knownNames = new KnownNames($this->table, $this->cache);
        $stamps = DecisionStampFactoryFake::stamps(new ClockFake(self::NOW));

        return new ObservationDecision(
            $this->declaration,
            $this->drafts(),
            new DeclareOutcomeFactoryFake(),
            $this->table,
            new ObservationInbox(
                new ObservationRepositoryFake($this->table),
                $this->table,
                new TrackerFactoryFake(),
                $this->trackers,
                new DeclarationChecks(
                    new TrackerPatternFactoryFake(),
                    new DeclaredTrackersFake(),
                    new TrackerMatcherFactoryFake(),
                    $this->trackers
                ),
                $knownNames,
                $stamps
            ),
            $this->review,
            new ReviewMarking($this->trackers, $this->table),
            $knownNames,
            $stamps,
            $this->logger
        );
    }

    private function drafts(): ObservationDraftFactoryInterface
    {
        return new class implements ObservationDraftFactoryInterface {
            public function create(
                string $categoryCode,
                string $pattern = '',
                string $provider = '',
                string $providerUrl = '',
                string $purpose = '',
                string $retention = '',
                bool $holdBackHost = false
            ): ObservationDraftInterface {
                return new ObservationDraft(
                    $categoryCode,
                    $pattern,
                    $provider,
                    $providerUrl,
                    $purpose,
                    $retention,
                    $holdBackHost
                );
            }
        };
    }
}
