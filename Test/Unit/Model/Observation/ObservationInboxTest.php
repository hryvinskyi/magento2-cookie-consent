<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\ObservationRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\ObservationRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Model\Observation\DeclarationChecks;
use Hryvinskyi\CookieConsent\Model\Observation\KnownNames;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationInbox;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerPattern;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentCacheFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\DeclaredTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerMatcherFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\DecisionStampFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\DeclaredTrackersFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ObservationRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ObservationTableFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\TrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\TrackerRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;

/**
 * A person's acts: a classification declares through the tracker repository in one transaction, ignoring bars the
 * name for good, and an act from the wrong status is refused
 */
class ObservationInboxTest extends TestCase
{
    /**
     * @var ObservationTableFake
     */
    private ObservationTableFake $table;
    /**
     * @var TrackerRepositoryFake
     */
    private TrackerRepositoryFake $trackers;
    /**
     * @var TrackerFactoryFake
     */
    private TrackerFactoryFake $trackerFactory;
    /**
     * @var DeclaredTrackersFake
     */
    private DeclaredTrackersFake $declared;
    /**
     * @var ConsentCacheFake
     */
    private ConsentCacheFake $cache;

    protected function setUp(): void
    {
        $this->table = new ObservationTableFake();
        $this->trackers = new TrackerRepositoryFake($this->table);
        $this->trackerFactory = new TrackerFactoryFake();
        $this->declared = new DeclaredTrackersFake();
        $this->cache = new ConsentCacheFake();
    }

    public function testClassifyingDeclaresTheTrackerAndTheObservationInOneTransaction(): void
    {
        $id = $this->table->seed(StorageKind::LocalStorage, 'cart_v2');

        $tracker = $this->inbox()->classify($id, 'preferences', 'cart_v*');

        self::assertSame('cart_v*', $tracker->getPattern());
        self::assertSame(StorageKind::LocalStorage, $tracker->getStorageKind());
        self::assertSame('preferences', $tracker->getCategoryCode());
        self::assertSame(['cart_v*'], $this->trackerFactory->observed, 'A name the shop observed is declared so.');
        self::assertSame([], $this->trackerFactory->manual);
        self::assertSame(TrackerInterface::SOURCE_OBSERVED, $tracker->getSource());
        self::assertSame([true], $this->trackers->savedInTransaction, 'The tracker is saved inside the transaction.');
        self::assertSame(['open', 'commit'], $this->table->transactions);
        self::assertSame(ObservationStatus::Declared->value, $this->table->rows[$id]['status']);
        self::assertSame($tracker->getId(), $this->table->rows[$id]['tracker_id']);
        self::assertSame([[KnownNames::CACHE_TAG]], $this->cache->cleaned);
    }

    public function testAPatternThatDoesNotMatchTheNameIsRefusedAndNothingIsCreated(): void
    {
        $id = $this->table->seed(StorageKind::Cookie, '_ga_ABC');

        $this->assertRefused(
            ObservationRuleReason::PatternMismatch,
            fn () => $this->inbox()->classify($id, 'statistics', '_gid*')
        );

        self::assertSame([], $this->trackerFactory->observed);
        self::assertSame([], $this->table->transactions);
        self::assertSame(ObservationStatus::Waiting->value, $this->table->rows[$id]['status']);
    }

    public function testATrackerRuleRefusalSurfacesAsItIsAndTheObservationStaysWaiting(): void
    {
        $id = $this->table->seed(StorageKind::Cookie, '_shop');
        $this->trackers->refusal = TrackerRuleReason::CategoryUnknown;

        try {
            $this->inbox()->classify($id, 'nonexistent', '_shop');
            self::fail('The refused tracker was declared.');
        } catch (TrackerRuleException $e) {
            self::assertSame(TrackerRuleReason::CategoryUnknown, $e->getReason());
        }

        self::assertSame(['open', 'rollback'], $this->table->transactions);
        self::assertSame(ObservationStatus::Waiting->value, $this->table->rows[$id]['status']);
        self::assertNull($this->table->rows[$id]['tracker_id']);
        self::assertSame([], $this->trackers->trackers);
    }

    public function testAPatternOutsideTheGrammarIsLeftToTheTrackerRules(): void
    {
        $id = $this->table->seed(StorageKind::Cookie, '_shop');
        $this->trackers->refusal = TrackerRuleReason::PatternInvalid;

        $this->expectException(TrackerRuleException::class);
        try {
            $this->inbox()->classify($id, 'statistics', 'not a pattern');
        } finally {
            self::assertSame(['not a pattern'], $this->trackerFactory->observed);
        }
    }

    public function testWhenADeclaredTrackerAlreadyMatchesNothingIsCreatedAndTheObservationGoes(): void
    {
        $id = $this->table->seed(StorageKind::Cookie, '_ga_XYZ');
        $existing = $this->trackers->hold(new TrackerFake('_ga*', StorageKind::Cookie, 'statistics'));
        $this->declared->declared[] = (new DeclaredTrackerFactoryFake())->create(
            new TrackerPattern('_ga*'),
            StorageKind::Cookie,
            'statistics'
        );

        $tracker = $this->inbox()->classify($id, 'marketing', '_ga_XYZ');

        self::assertSame($existing, $tracker);
        self::assertSame([], $this->trackerFactory->observed);
        self::assertSame([], $this->table->rows);
        self::assertSame([[KnownNames::CACHE_TAG]], $this->cache->cleaned);
    }

    public function testIgnoringBarsTheNameAndRestoringKeepsTheBar(): void
    {
        $id = $this->table->seed(StorageKind::Cookie, '_noise');
        $inbox = $this->inbox();

        $inbox->ignore($id);
        self::assertSame(ObservationStatus::Ignored->value, $this->table->rows[$id]['status']);
        self::assertTrue($this->table->rows[$id]['is_auto_barred']);

        $inbox->restore($id);
        self::assertSame(ObservationStatus::Waiting->value, $this->table->rows[$id]['status']);
        self::assertTrue($this->table->rows[$id]['is_auto_barred'], 'The bar stays.');
        self::assertCount(2, $this->cache->cleaned, 'Each act forgets the known names.');
    }

    public function testClassifyingAndIgnoringStampTheRowWithNoNameAndRestoringClearsTheStamp(): void
    {
        $declared = $this->table->seed(StorageKind::Cookie, '_declared_here');
        $ignored = $this->table->seed(StorageKind::Cookie, '_ignored_here');
        $inbox = $this->inbox();

        $inbox->classify($declared, 'statistics', '_declared_here');
        $inbox->ignore($ignored);

        self::assertSame('', $this->table->stamps[$declared]->getActor(), 'This contract is not told who acts.');
        self::assertSame(1794528000, $this->table->stamps[$declared]->getDecidedAt());
        self::assertSame('', $this->table->stamps[$ignored]->getActor());

        $inbox->restore($ignored);
        self::assertArrayNotHasKey($ignored, $this->table->stamps, 'A restored row waits without a stamp.');
    }

    public function testAnActFromAnotherStatusIsRefused(): void
    {
        $ignored = $this->table->seed(StorageKind::Cookie, '_ignored', ['status' => ObservationStatus::Ignored->value]);
        $waiting = $this->table->seed(StorageKind::Cookie, '_waiting');
        $declared = $this->table->seed(StorageKind::Cookie, '_declared', [
            'status' => ObservationStatus::Declared->value,
        ]);
        $inbox = $this->inbox();

        $this->assertRefused(ObservationRuleReason::Status, fn () => $inbox->ignore($ignored));
        $this->assertRefused(ObservationRuleReason::Status, fn () => $inbox->restore($waiting));
        $this->assertRefused(
            ObservationRuleReason::Status,
            fn () => $inbox->classify($ignored, 'statistics', '_ignored')
        );
        $this->assertRefused(ObservationRuleReason::Status, fn () => $inbox->ignore($declared));
        $this->assertRefused(ObservationRuleReason::Status, fn () => $inbox->restore($declared));
        self::assertSame([], $this->trackerFactory->observed);
    }

    public function testAnActOnAnObservationThatDoesNotExistIsNoSuchEntity(): void
    {
        $this->expectException(NoSuchEntityException::class);

        $this->inbox()->ignore(404);
    }

    /**
     * @param ObservationRuleReason $reason
     * @param callable(): mixed $act
     */
    private function assertRefused(ObservationRuleReason $reason, callable $act): void
    {
        try {
            $act();
            self::fail('The act was not refused.');
        } catch (ObservationRuleException $e) {
            self::assertSame($reason, $e->getReason());
        }
    }

    private function inbox(): ObservationInbox
    {
        return new ObservationInbox(
            new ObservationRepositoryFake($this->table),
            $this->table,
            $this->trackerFactory,
            $this->trackers,
            new DeclarationChecks(
                new TrackerPatternFactoryFake(),
                $this->declared,
                new TrackerMatcherFactoryFake(),
                $this->trackers
            ),
            new KnownNames($this->table, $this->cache),
            DecisionStampFactoryFake::stamps()
        );
    }
}
