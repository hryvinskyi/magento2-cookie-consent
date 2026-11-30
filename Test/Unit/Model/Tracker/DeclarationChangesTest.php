<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Model\Tracker\ChangeCollapse;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclarationChanges;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyRevisionFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Revision\Fake\DateTimeImmutableFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Revision\Fake\GeneratedDateFactoryStandIn;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\ChangeJournalRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerChangeFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * The changes of the current revision are read once and netted per tracker: the kind and pattern of the last
 * change, the time of the first, a removed tracker without its id, counts per change for the strip
 */
class DeclarationChangesTest extends TestCase
{
    /**
     * @var ChangeJournalRowsFake
     */
    private ChangeJournalRowsFake $rows;

    /**
     * @var PolicyRevisionFake
     */
    private PolicyRevisionFake $revision;

    protected function setUp(): void
    {
        GeneratedDateFactoryStandIn::standInForDateFactory();
        $this->rows = new ChangeJournalRowsFake();
        $this->revision = new PolicyRevisionFake(4);
    }

    public function testEachTrackersChangesAreNettedAndTheStripIsCounted(): void
    {
        $this->rows->now = 1_000;
        $this->rows->append(1, StorageKind::Cookie, '_ga', TrackerChangeKind::Added, 4);
        $this->rows->append(2, StorageKind::Cookie, '_fbp', TrackerChangeKind::Edited, 4);
        $this->rows->append(1, StorageKind::Cookie, '_ga_*', TrackerChangeKind::Edited, 4);
        $this->rows->append(3, StorageKind::LocalStorage, 'cart', TrackerChangeKind::Edited, 4);
        $this->rows->append(3, StorageKind::LocalStorage, 'cart', TrackerChangeKind::Removed, 4);
        $this->rows->append(5, StorageKind::Cookie, '_tmp', TrackerChangeKind::Added, 4);
        $this->rows->append(5, StorageKind::Cookie, '_tmp', TrackerChangeKind::Removed, 4);

        $changes = $this->changes()->sinceCurrentRevision();

        self::assertSame(4, $changes->getRevision());
        $list = $changes->getChanges();
        self::assertCount(3, $list, 'A tracker added and removed again is not listed.');
        self::assertSame([1, 2, null], array_map(static fn ($change) => $change->getTrackerId(), $list));
        self::assertSame(
            [TrackerChangeKind::Added, TrackerChangeKind::Edited, TrackerChangeKind::Removed],
            array_map(static fn ($change) => $change->getChange(), $list)
        );
        self::assertSame('_ga_*', $list[0]->getPattern(), 'The pattern of the last change.');
        self::assertSame(1_000, $list[0]->getChangedAt()->getTimestamp(), 'The time of the first change.');
        self::assertSame(StorageKind::LocalStorage, $list[2]->getStorageKind());
        self::assertSame('cart', $list[2]->getPattern());

        self::assertSame(1, $changes->count(TrackerChangeKind::Added));
        self::assertSame(1, $changes->count(TrackerChangeKind::Edited));
        self::assertSame(1, $changes->count(TrackerChangeKind::Removed));
        self::assertSame(TrackerChangeKind::Added, $changes->changeOf(1));
        self::assertSame(TrackerChangeKind::Edited, $changes->changeOf(2));
        self::assertNull($changes->changeOf(3), 'A removed tracker carries no id to look up.');
        self::assertNull($changes->changeOf(99));
    }

    public function testOnlyTheChangesOfTheCurrentRevisionAreRead(): void
    {
        $this->rows->append(1, StorageKind::Cookie, '_ga', TrackerChangeKind::Added, 3);
        $this->revision->revision = 5;
        $this->rows->append(2, StorageKind::Cookie, '_gid', TrackerChangeKind::Edited, 5);

        $changes = $this->changes()->sinceCurrentRevision();

        self::assertSame([5], $this->rows->reads);
        self::assertSame(5, $changes->getRevision());
        self::assertCount(1, $changes->getChanges());
        self::assertNull($changes->changeOf(1));
    }

    public function testAfterARaiseThereAreNoChanges(): void
    {
        $this->rows->append(1, StorageKind::Cookie, '_ga', TrackerChangeKind::Added, 4);
        $this->revision->revision = 5;

        $changes = $this->changes()->sinceCurrentRevision();

        self::assertSame([], $changes->getChanges());
        self::assertSame(0, $changes->count(TrackerChangeKind::Added));
    }

    public function testAJournalRowOfNoKnownChangeFailsLoudly(): void
    {
        $this->rows->rows[] = [
            'tracker_id' => 1,
            'storage_kind' => 'cookie',
            'pattern' => '_ga',
            'change' => 'renamed',
            'changed_at' => 1,
            'revision' => 4,
        ];

        $this->expectException(\UnexpectedValueException::class);
        $this->changes()->sinceCurrentRevision();
    }

    private function changes(): DeclarationChanges
    {
        return new DeclarationChanges(
            $this->rows,
            $this->revision,
            new ChangeCollapse(),
            new TrackerChangeFactoryFake(),
            new DateTimeImmutableFactoryFake()
        );
    }
}
