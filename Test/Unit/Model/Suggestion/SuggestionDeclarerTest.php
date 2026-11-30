<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Api\Exception\SuggestionReviewException;
use Hryvinskyi\CookieConsent\Api\Exception\SuggestionReviewReason;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\DecidingWorld;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\Observations;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionTableFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;
use PHPUnit\Framework\TestCase;

/**
 * The declaring transaction against fakes: the catalogue's path with phrases, every other advisor's with texts, a
 * refusal that rolls back and is a skip, an observation that stopped waiting, and a person's acceptance
 */
class SuggestionDeclarerTest extends TestCase
{
    private const DAY = '2026-11-14';
    private const NAME = '_vx';

    /**
     * @var DecidingWorld
     */
    private DecidingWorld $world;

    protected function setUp(): void
    {
        $this->world = new DecidingWorld(new Observations(), new SuggestionTableFake());
        $this->world->observations->add(1, self::NAME, daysSeen: 3);
    }

    public function testTheCataloguesSuggestionBecomesACatalogueTrackerWordedByItsPhrases(): void
    {
        $this->world->propose(1, 'catalog', 'preferences', '_v*', 1.0, 'Known Ltd', 'Keeps a choice.', 'Session');

        $tracker = $this->world->declarer()->declareAutomatically(
            $this->observation(),
            $this->suggestion('catalog'),
            self::DAY
        );

        self::assertSame(['known'], $this->world->trackerFactory->calls);
        self::assertInstanceOf(TrackerFake::class, $tracker);
        self::assertSame('catalog', $tracker->getOrigin());
        self::assertSame('_v*', $tracker->getPattern());
        self::assertSame('Keeps a choice.', $tracker->getPurposePhrase());
        self::assertSame('Session', $tracker->getRetentionPhrase());
        self::assertSame([], $tracker->getTexts());
        self::assertFalse($tracker->isReviewed());
        self::assertFalse($tracker->isRequired());
    }

    public function testAnotherAdvisorsSuggestionBecomesAProposedTrackerWithItsTextsAndConfidence(): void
    {
        $this->world->propose(1, 'model', 'statistics', self::NAME, 0.9, 'Known Ltd', 'Counts visits.', '1 year');

        $tracker = $this->world->declarer()->declareAutomatically(
            $this->observation(),
            $this->suggestion('model'),
            self::DAY
        );

        self::assertSame(['proposed'], $this->world->trackerFactory->calls);
        self::assertNotNull($tracker);
        self::assertSame('model', $tracker->getOrigin());
        self::assertSame(0.9, $tracker->getConfidence());
        self::assertSame('', $tracker->getPurposePhrase());
        $text = $tracker->getText(0);
        self::assertNotNull($text);
        self::assertSame('Counts visits.', $text->getPurpose());
        self::assertSame('1 year', $text->getRetention());
        self::assertFalse($tracker->isReviewed());
    }

    public function testADeclarationIsOneTransactionThatDeclaresTheObservationAndStampsTheDay(): void
    {
        $this->world->propose(1, 'model', 'statistics', self::NAME);

        $tracker = $this->world->declarer()->declareAutomatically(
            $this->observation(),
            $this->suggestion('model'),
            self::DAY
        );

        self::assertNotNull($tracker);
        self::assertSame(['open', 'declared 1', 'commit'], $this->world->rows->journal);
        $observation = $this->world->observations->getById(1);
        self::assertSame(ObservationStatus::Declared, $observation->getStatus());
        self::assertSame($tracker->getId(), $observation->getTrackerId());
        self::assertSame([1 => ['model' => self::DAY]], $this->world->table->autoDeclaredOn);
        self::assertSame(1, $this->world->knownNames->forgotten);
    }

    public function testARefusingTrackerRuleRollsBackAndIsASkip(): void
    {
        $this->world->propose(1, 'model', 'statistics', self::NAME);
        $this->world->trackers->refuseNext = TrackerRuleReason::CategoryUnknown;

        $tracker = $this->world->declarer()->declareAutomatically(
            $this->observation(),
            $this->suggestion('model'),
            self::DAY
        );

        self::assertNull($tracker);
        self::assertSame(['open', 'rollback'], $this->world->rows->journal);
        self::assertSame(ObservationStatus::Waiting, $this->world->observations->getById(1)->getStatus());
        self::assertSame([], $this->world->trackers->trackers);
        self::assertSame([], $this->world->table->autoDeclaredOn);
        self::assertSame(0, $this->world->knownNames->forgotten);
        $this->assertSkipLogged('category_unknown');
    }

    public function testAPatternTakenAMomentAgoIsASkip(): void
    {
        $this->world->propose(1, 'model', 'statistics', self::NAME);
        $this->world->trackers->hold(new TrackerFake(self::NAME));

        $tracker = $this->world->declarer()->declareAutomatically(
            $this->observation(),
            $this->suggestion('model'),
            self::DAY
        );

        self::assertNull($tracker);
        self::assertCount(1, $this->world->trackers->trackers);
        self::assertSame(ObservationStatus::Waiting, $this->world->observations->getById(1)->getStatus());
        $this->assertSkipLogged('pattern_taken');
    }

    public function testAnObservationThatStoppedWaitingIsASkipAndTheSavedTrackerIsRolledBack(): void
    {
        $this->world->propose(1, 'model', 'statistics', self::NAME);
        $stale = $this->observation();
        $suggestion = $this->suggestion('model');
        $this->world->observations->change(1, ObservationStatus::Declared, 77, false);

        $tracker = $this->world->declarer()->declareAutomatically($stale, $suggestion, self::DAY);

        self::assertNull($tracker);
        self::assertSame(['open', 'declared 1', 'rollback'], $this->world->rows->journal);
        self::assertSame([], $this->world->trackers->trackers);
        self::assertSame(77, $this->world->observations->getById(1)->getTrackerId());
        $this->assertSkipLogged('not_waiting');
    }

    public function testAPersonsAcceptanceIsReviewedAndStampsNoDay(): void
    {
        $this->world->propose(1, 'model', 'necessary', self::NAME, 0.4, 'Invented Inc');

        $tracker = $this->world->declarer()->accept($this->observation(), $this->suggestion('model'));

        self::assertTrue($tracker->isReviewed());
        self::assertSame('necessary', $tracker->getCategoryCode());
        self::assertSame(ObservationStatus::Declared, $this->world->observations->getById(1)->getStatus());
        self::assertSame([], $this->world->table->autoDeclaredOn);
    }

    public function testAPersonsAcceptanceRefusedByATrackerRuleThrowsAfterTheRollback(): void
    {
        $this->world->propose(1, 'model', 'statistics', self::NAME);
        $this->world->trackers->refuseNext = TrackerRuleReason::CategoryUnknown;

        try {
            $this->world->declarer()->accept($this->observation(), $this->suggestion('model'));
            self::fail('The refusal did not reach the person.');
        } catch (TrackerRuleException $e) {
            self::assertSame(TrackerRuleReason::CategoryUnknown, $e->getReason());
        }

        self::assertSame(['open', 'rollback'], $this->world->rows->journal);
        self::assertSame(ObservationStatus::Waiting, $this->world->observations->getById(1)->getStatus());
    }

    public function testAPersonsAcceptanceOfAnObservationThatStoppedWaitingIsRefused(): void
    {
        $this->world->propose(1, 'model', 'statistics', self::NAME);
        $stale = $this->observation();
        $suggestion = $this->suggestion('model');
        $this->world->observations->change(1, ObservationStatus::Ignored, null, true);

        try {
            $this->world->declarer()->accept($stale, $suggestion);
            self::fail('A declaration of an observation that is not waiting was accepted.');
        } catch (SuggestionReviewException $e) {
            self::assertSame(SuggestionReviewReason::NotWaiting, $e->getReason());
        }

        self::assertSame([], $this->world->trackers->trackers);
    }

    public function testTheAutomaticDeclarationAndAnAcceptanceStampTheObservationWithNoName(): void
    {
        $this->world->observations->add(2, '_vy', daysSeen: 3);
        $this->world->propose(1, 'model', 'statistics', self::NAME, 0.9, 'Known Ltd', 'Counts visits.', '1 year');
        $this->world->propose(2, 'model', 'statistics', '_vy', 0.9, 'Known Ltd', 'Counts visits.', '1 year');

        $this->world->declarer()->declareAutomatically($this->observation(), $this->suggestion('model'), self::DAY);
        $this->world->declarer()->accept(
            $this->world->observations->getById(2),
            $this->world->repository()->get(2, 'model')
        );

        self::assertSame('', $this->world->rows->stamps[1]->getActor(), 'The advising run is no person.');
        self::assertSame('', $this->world->rows->stamps[2]->getActor(), 'An acceptance is not told who accepts.');
    }

    private function observation(): ObservationInterface
    {
        return $this->world->observations->getById(1);
    }

    private function suggestion(string $advisor): SuggestionInterface
    {
        return $this->world->repository()->get(1, $advisor);
    }

    private function assertSkipLogged(string $reason): void
    {
        self::assertCount(1, $this->world->logger->records);
        $record = $this->world->logger->records[0];
        self::assertSame(['observation_id' => 1, 'advisor' => 'model', 'reason' => $reason], $record['context']);
        self::assertStringNotContainsString(self::NAME, $record['message']);
    }
}
