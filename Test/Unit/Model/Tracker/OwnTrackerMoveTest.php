<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnTrackers;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker as TrackerResource;
use Hryvinskyi\CookieConsent\Model\Tracker\ChangeJournal;
use Hryvinskyi\CookieConsent\Model\Tracker\OwnTrackerMove;
use Hryvinskyi\CookieConsent\Model\Tracker\Tracker;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerRules;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerTextFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\VisibleChange;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyChangeFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyRevisionFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerSourceFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerSourcesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\ChangeJournalRowsFake;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * The module's own consent cookie tracker moves to the new name through every tracker rule but the pattern lock,
 * in one transaction, and announces a policy change; a foreign tracker is refused as locked, a taken name as taken,
 * and the same name or no tracker under the old name changes nothing
 */
class OwnTrackerMoveTest extends TestCase
{
    private const ID = 7;
    private const FROM = 'hryvinskyi_cookie_consent';
    private const TO = 'shop_consent';

    /**
     * @var TrackerResource&MockObject
     */
    private TrackerResource $resource;

    /**
     * @var PolicyChangeFake
     */
    private PolicyChangeFake $policyChange;

    /**
     * @var ChangeJournalRowsFake
     */
    private ChangeJournalRowsFake $journal;

    /**
     * Every pattern the resource was asked to save, in order
     *
     * @var list<string>
     */
    private array $savedPatterns = [];

    /**
     * Each transaction step the resource took, in order
     *
     * @var list<string>
     */
    private array $steps = [];

    protected function setUp(): void
    {
        $this->savedPatterns = [];
        $this->steps = [];
        $this->policyChange = new PolicyChangeFake();
        $this->journal = new ChangeJournalRowsFake();
        $this->resource = $this->createMock(TrackerResource::class);
        $this->resource->method('getIdFieldName')->willReturn(Tracker::ID);
        $this->resource->method('beginTransaction')->willReturnCallback(function (): TrackerResource {
            $this->steps[] = 'begin';

            return $this->resource;
        });
        $this->resource->method('commit')->willReturnCallback(function (): TrackerResource {
            $this->steps[] = 'commit';

            return $this->resource;
        });
        $this->resource->method('rollBack')->willReturnCallback(function (): TrackerResource {
            $this->steps[] = 'rollback';

            return $this->resource;
        });
    }

    public function testTheModulesOwnTrackerMovesInOneTransactionAndAPolicyChangeIsAnnounced(): void
    {
        $this->resource->method('isPatternTaken')->willReturn(false);
        $this->resource->method('save')->willReturnCallback(function (Tracker $tracker): TrackerResource {
            $this->savedPatterns[] = $tracker->getPattern();

            return $this->resource;
        });

        self::assertTrue($this->move($this->own())->moveTo(self::FROM, self::TO));

        self::assertSame([self::TO], $this->savedPatterns);
        self::assertSame(['begin', 'commit'], $this->steps);
        self::assertCount(1, $this->policyChange->announced);
        self::assertSame(
            [[self::ID, self::TO, 'edited', 3]],
            array_map(
                static fn (array $row): array => [
                    $row['tracker_id'],
                    $row['pattern'],
                    $row['change'],
                    $row['revision'],
                ],
                $this->journal->rows
            ),
            'The move is journaled as an edit under the current revision.'
        );
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function foreign(): array
    {
        return [
            'another provider\'s required cookie' => [['provider' => 'Counter']],
            'a tracker a merchant declared' => [['origin' => TrackerInterface::ORIGIN_MANUAL]],
            'an optional tracker' => [['is_required' => 0]],
        ];
    }

    /**
     * @param array<string, mixed> $override
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('foreign')]
    public function testAForeignTrackerUnderTheOldNameIsRefusedAsLocked(array $override): void
    {
        $this->resource->expects(self::never())->method('save');

        try {
            $this->move($this->own($override))->moveTo(self::FROM, self::TO);
            self::fail('The move is refused.');
        } catch (TrackerRuleException $e) {
            self::assertSame(TrackerRuleReason::RequiredLocked, $e->getReason());
        }
        self::assertSame([], $this->policyChange->announced);
    }

    public function testTheStoresCookieAnotherCatalogueDeclaresIsRefusedAsLocked(): void
    {
        $this->resource->expects(self::never())->method('save');
        $platform = (new KnownTrackerFactoryFake())->create(
            self::FROM,
            StorageKind::Cookie,
            'necessary',
            TrackerInterface::PROVIDER_STORE,
            '',
            'Protects forms.',
            '1 day',
            true
        );

        try {
            $this->move($this->own(), [$platform])->moveTo(self::FROM, self::TO);
            self::fail('The move is refused.');
        } catch (TrackerRuleException $e) {
            self::assertSame(TrackerRuleReason::RequiredLocked, $e->getReason());
        }
        self::assertSame([], $this->policyChange->announced);
    }

    public function testTheConsentCookieItsOwnCatalogueStillListsMoves(): void
    {
        $this->resource->method('isPatternTaken')->willReturn(false);
        $consent = (new KnownTrackerFactoryFake())->create(
            self::FROM,
            StorageKind::Cookie,
            'necessary',
            TrackerInterface::PROVIDER_STORE,
            '',
            'Remembers which kinds of cookies you allowed.',
            'Until your choice expires',
            true
        );

        self::assertTrue($this->move($this->own(), [$consent], [$consent])->moveTo(self::FROM, self::TO));
    }

    public function testANameAnotherCookieTrackerHasIsRefusedAsTaken(): void
    {
        $this->resource->method('isPatternTaken')
            ->with(StorageKind::Cookie, self::TO, self::ID)
            ->willReturn(true);
        $this->resource->expects(self::never())->method('save');

        try {
            $this->move($this->own())->moveTo(self::FROM, self::TO);
            self::fail('The move is refused.');
        } catch (TrackerRuleException $e) {
            self::assertSame(TrackerRuleReason::PatternTaken, $e->getReason());
        }
        self::assertSame([], $this->steps);
    }

    public function testANameTakenBetweenTheCheckAndTheWriteIsRolledBackAndRefusedAsTaken(): void
    {
        $this->resource->method('isPatternTaken')->willReturn(false);
        $this->resource->method('save')->willThrowException(new AlreadyExistsException());

        try {
            $this->move($this->own())->moveTo(self::FROM, self::TO);
            self::fail('The move is refused.');
        } catch (TrackerRuleException $e) {
            self::assertSame(TrackerRuleReason::PatternTaken, $e->getReason());
        }
        self::assertSame(['begin', 'rollback'], $this->steps);
        self::assertSame([], $this->policyChange->announced);
    }

    public function testANameTheGrammarRefusesIsRefusedByTheRules(): void
    {
        $this->resource->method('isPatternTaken')->willReturn(false);
        $this->resource->expects(self::never())->method('save');

        $this->expectException(TrackerRuleException::class);

        $this->move($this->own())->moveTo(self::FROM, 'shop consent');
    }

    public function testTheSameNameChangesNothing(): void
    {
        $this->resource->expects(self::never())->method('save');

        self::assertFalse($this->move($this->own())->moveTo(self::FROM, self::FROM));
        self::assertSame([], $this->policyChange->announced);
    }

    public function testNoTrackerUnderTheOldNameChangesNothing(): void
    {
        $this->resource->expects(self::never())->method('save');

        self::assertFalse($this->move(null)->moveTo(self::FROM, self::TO));
        self::assertSame([], $this->policyChange->announced);
    }

    /**
     * The move, over a repository that holds the given row under the old name
     *
     * @param array<string, mixed>|null $row
     * @param list<\Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface> $catalogued every catalogue's entries
     * @param list<\Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface> $own this module's catalogue's entries
     * @return OwnTrackerMove
     */
    private function move(?array $row, array $catalogued = [], array $own = []): OwnTrackerMove
    {
        $trackers = $this->createStub(TrackerRepositoryInterface::class);
        $trackers->method('find')->willReturnCallback(
            fn (StorageKind $kind, string $pattern): ?Tracker => $row !== null
                && $kind === StorageKind::Cookie && $pattern === $row[Tracker::PATTERN] ? $this->tracker($row) : null
        );
        $trackers->method('getById')->willReturnCallback(
            fn (int $id): Tracker => $this->tracker($row ?? [])
        );
        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn(1);
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStores')->willReturn([$store]);

        return new OwnTrackerMove(
            $trackers,
            $this->resource,
            new TrackerRules(new TrackerPatternFactoryFake(), new CategoryCodeGrammar()),
            new CategoryRepositoryFake([new CategoryFake('necessary', true), new CategoryFake('marketing')]),
            $stores,
            $this->policyChange,
            new ChangeJournal($this->journal, new PolicyRevisionFake(3), new VisibleChange()),
            new KnownTrackerSourcesFake($catalogued),
            new KnownTrackerSourceFake('consent', $own)
        );
    }

    /**
     * The row of the module's own consent cookie tracker, with some fields replaced
     *
     * @param array<string, mixed> $override
     * @return array<string, mixed>
     */
    private function own(array $override = []): array
    {
        return array_merge([
            Tracker::ID => self::ID,
            Tracker::PATTERN => self::FROM,
            Tracker::STORAGE_KIND => StorageKind::Cookie->value,
            Tracker::CATEGORY_CODE => 'necessary',
            Tracker::PROVIDER => OwnTrackers::PROVIDER,
            Tracker::PROVIDER_URL => '',
            Tracker::IS_REQUIRED => 1,
            Tracker::ORIGIN => TrackerInterface::ORIGIN_CATALOG,
            Tracker::IS_REVIEWED => 1,
            Tracker::PURPOSE_PHRASE => 'Remembers which kinds of cookies you allowed.',
            Tracker::RETENTION_PHRASE => 'Until your choice expires',
        ], $override);
    }

    /**
     * A tracker model holding the row, as the repository reads one
     *
     * @param array<string, mixed> $row
     * @return Tracker
     */
    private function tracker(array $row): Tracker
    {
        $context = $this->createStub(Context::class);
        $context->method('getEventDispatcher')->willReturn($this->createStub(ManagerInterface::class));

        return new Tracker(
            $context,
            $this->createStub(Registry::class),
            $this->createStub(TrackerTextFactoryInterface::class),
            $this->resource,
            null,
            $row
        );
    }
}
