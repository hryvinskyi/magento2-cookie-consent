<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Exception\SuggestionReviewException;
use Hryvinskyi\CookieConsent\Api\Exception\SuggestionReviewReason;
use Hryvinskyi\CookieConsent\Api\SuggestionReviewInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\Area\RequestAreas;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionReview;
use Hryvinskyi\CookieConsent\Model\Suggestion\TrackerUndo;
use Hryvinskyi\CookieConsent\Model\Suggestion\VerdictExplainer;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\DecidingWorld;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\Observations;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\RunAreaFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SteppingClock;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionTableFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A person's acts against fakes: accepting, the essential category included; undoing, which bars the observation
 * and refuses a reviewed tracker; explaining, which changes nothing; and the areas none of them is called from
 */
class SuggestionReviewTest extends TestCase
{
    private const DAY = '2026-11-14';

    /**
     * 2026-11-14 12:00 UTC
     */
    private const NOW = 1794657600;

    /**
     * @var DecidingWorld
     */
    private DecidingWorld $world;

    /**
     * @var RunAreaFake
     */
    private RunAreaFake $area;

    protected function setUp(): void
    {
        $this->world = new DecidingWorld(new Observations(), new SuggestionTableFake());
        $this->area = new RunAreaFake('adminhtml');
        $this->world->observations->add(1, '_vx', daysSeen: 3);
    }

    public function testAPersonMayAcceptIntoTheEssentialCategoryAndTheTrackerIsReviewed(): void
    {
        $this->world->propose(1, 'model', 'necessary', '_v*', 0.5, 'Invented Inc');

        $tracker = $this->review()->accept(1, 'model');

        self::assertSame('necessary', $tracker->getCategoryCode());
        self::assertSame('_v*', $tracker->getPattern());
        self::assertSame('model', $tracker->getOrigin());
        self::assertTrue($tracker->isReviewed());
        $observation = $this->world->observations->getById(1);
        self::assertSame(ObservationStatus::Declared, $observation->getStatus());
        self::assertSame($tracker->getId(), $observation->getTrackerId());
    }

    public function testAcceptingTheCataloguesSuggestionMakesACatalogueTracker(): void
    {
        $this->world->propose(1, 'catalog', 'statistics', '_vx', 1.0, 'Known Ltd', 'Counts visits.', '1 year');

        $tracker = $this->review()->accept(1, 'catalog');

        self::assertSame(['known'], $this->world->trackerFactory->calls);
        self::assertSame('catalog', $tracker->getOrigin());
        self::assertSame('Counts visits.', $tracker->getPurposePhrase());
        self::assertTrue($tracker->isReviewed());
    }

    public function testASuggestionThatDoesNotExistIsRefused(): void
    {
        $this->world->propose(1, 'model', 'statistics', '_vx');

        $this->assertRefused(SuggestionReviewReason::NoSuggestion, fn () => $this->review()->accept(1, 'other'));
        self::assertSame([], $this->world->trackers->trackers);
    }

    public function testAnObservationThatIsNotWaitingIsRefused(): void
    {
        $this->world->propose(1, 'model', 'statistics', '_vx');
        $this->world->observations->change(1, ObservationStatus::Ignored, null, true);

        $this->assertRefused(SuggestionReviewReason::NotWaiting, fn () => $this->review()->accept(1, 'model'));
        self::assertSame([], $this->world->trackers->trackers);
    }

    public function testAnObservationThatDoesNotExistIsNotFound(): void
    {
        $this->expectException(NoSuchEntityException::class);

        $this->review()->accept(9, 'model');
    }

    public function testUndoingDeletesTheTrackerAndBarsTheObservationForGood(): void
    {
        $trackerId = $this->declaredAutomatically();

        $this->review()->undo($trackerId);

        self::assertSame([], $this->world->trackers->trackers);
        $observation = $this->world->observations->getById(1);
        self::assertSame(ObservationStatus::Waiting, $observation->getStatus());
        self::assertTrue($observation->isAutoBarred());
        self::assertNull($observation->getTrackerId());
        self::assertSame(
            ['open', 'lock ' . $trackerId, 'reopen 1', 'commit'],
            array_slice($this->world->rows->journal, -4)
        );
        self::assertSame([1 => ['model' => self::DAY]], $this->world->table->autoDeclaredOn);
        self::assertSame('barred', $this->review()->explain(1));
    }

    public function testUndoingAReviewedTrackerIsRefusedAndChangesNothing(): void
    {
        $trackerId = $this->declaredAutomatically();
        $this->world->trackers->trackers[$trackerId]->markReviewed();
        $journal = $this->world->rows->journal;

        $this->assertRefused(SuggestionReviewReason::Reviewed, fn () => $this->review()->undo($trackerId));

        self::assertArrayHasKey($trackerId, $this->world->trackers->trackers);
        self::assertSame(ObservationStatus::Declared, $this->world->observations->getById(1)->getStatus());
        self::assertSame($journal, $this->world->rows->journal);
    }

    public function testUndoingATrackerNoDeclaredObservationNamesIsRefusedAndRolledBack(): void
    {
        $tracker = $this->world->trackers->hold(new TrackerFake('_other', reviewed: false));
        $trackerId = $tracker->id ?? 0;

        $this->assertRefused(SuggestionReviewReason::NoObservation, fn () => $this->review()->undo($trackerId));

        self::assertArrayHasKey($trackerId, $this->world->trackers->trackers);
        self::assertSame(['open', 'lock ' . $trackerId, 'rollback'], $this->world->rows->journal);
    }

    public function testExplainingGivesThePolicysVerdictAndChangesNothing(): void
    {
        $this->world->propose(1, 'model', 'statistics', '_vx');

        self::assertSame('declare', $this->review()->explain(1));
        self::assertSame(ObservationStatus::Waiting, $this->world->observations->getById(1)->getStatus());
        self::assertSame([], $this->world->rows->journal);
        self::assertSame([], $this->world->trackers->writes);

        $this->world->settings->autoDeclare = false;
        self::assertSame('auto_off', $this->review()->explain(1));
    }

    public function testExplainingAnObservationThatIsNotWaitingSaysSo(): void
    {
        $this->declaredAutomatically();

        self::assertSame(SuggestionReviewInterface::VERDICT_NOT_WAITING, $this->review()->explain(1));
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function refusedCalls(): array
    {
        $calls = [];
        foreach (['frontend', 'webapi_rest', 'webapi_soap', 'graphql'] as $area) {
            foreach (['accept', 'undo', 'explain'] as $act) {
                $calls[$act . ' in ' . $area] = [$area, $act];
            }
        }

        return $calls;
    }

    #[DataProvider('refusedCalls')]
    public function testNoActIsTakenInAStorefrontOrWebApiRequest(string $area, string $act): void
    {
        $this->world->propose(1, 'model', 'statistics', '_vx');
        $this->area->code = $area;
        $acts = [
            'accept' => fn () => $this->review()->accept(1, 'model'),
            'undo' => fn () => $this->review()->undo(1),
            'explain' => fn () => $this->review()->explain(1),
        ];

        try {
            $acts[$act]();
            self::fail('The ' . $act . ' was not refused in the "' . $area . '" area.');
        } catch (\LogicException $e) {
            self::assertStringContainsString($area, $e->getMessage());
        }

        self::assertSame([], $this->world->rows->journal);
        self::assertSame([], $this->world->trackers->writes);
    }

    /**
     * Declare the observation's proposal without a person, as a run would; returns the tracker's id
     */
    private function declaredAutomatically(): int
    {
        $this->world->propose(1, 'model', 'statistics', '_vx');
        $tracker = $this->world->declarer()->declareAutomatically(
            $this->world->observations->getById(1),
            $this->world->repository()->get(1, 'model'),
            self::DAY
        );
        self::assertNotNull($tracker);

        return $tracker->getId() ?? 0;
    }

    /**
     * @param \Closure(): mixed $act
     */
    private function assertRefused(SuggestionReviewReason $reason, \Closure $act): void
    {
        try {
            $act();
            self::fail('The act was not refused.');
        } catch (SuggestionReviewException $e) {
            self::assertSame($reason, $e->getReason());
        }
    }

    private function review(): SuggestionReview
    {
        return new SuggestionReview(
            $this->area,
            new RequestAreas(),
            $this->world->observations,
            $this->world->repository(),
            $this->world->declarer(),
            new TrackerUndo($this->world->trackers, $this->world->rows, $this->world->knownNames),
            new VerdictExplainer(
                $this->world->repository(),
                $this->world->policy(),
                $this->world,
                new SteppingClock(self::NOW)
            )
        );
    }
}
