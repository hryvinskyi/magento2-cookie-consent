<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Tracker\ChangeJournal;
use Hryvinskyi\CookieConsent\Model\Tracker\VisibleChange;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyRevisionFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\ChangeJournalRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;
use PHPUnit\Framework\TestCase;

/**
 * An insert is journaled added, a delete removed, an update edited only when a visitor reads something else; every
 * row carries the revision current when it was written
 */
class ChangeJournalTest extends TestCase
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
        $this->rows = new ChangeJournalRowsFake();
        $this->revision = new PolicyRevisionFake(4);
    }

    public function testANewTrackerIsAddedUnderTheCurrentRevision(): void
    {
        $this->journal()->recordSave(null, $this->tracker(7, '_ga'));

        self::assertSame(
            [[7, 'cookie', '_ga', 'added', 4]],
            $this->written()
        );
    }

    public function testAnUpdateAVisitorReadsIsEditedWithThePatternAsSaved(): void
    {
        $saved = $this->tracker(7, '_ga_*');

        $this->journal()->recordSave($this->tracker(7, '_ga'), $saved);

        self::assertSame([[7, 'cookie', '_ga_*', 'edited', 4]], $this->written());
    }

    public function testATextOnlyEditIsEdited(): void
    {
        $saved = $this->tracker(7, '_ga')->setText(2, 'Zählt Besuche', '');

        $this->journal()->recordSave($this->tracker(7, '_ga'), $saved);

        self::assertSame([[7, 'cookie', '_ga', 'edited', 4]], $this->written());
    }

    public function testAnUpdateNoVisitorReadsWritesNothing(): void
    {
        $stored = $this->tracker(7, '_ga');
        $stored->reviewed = false;

        $this->journal()->recordSave($stored, $this->tracker(7, '_ga')->markReviewed());

        self::assertSame([], $this->rows->rows);
    }

    public function testADeleteIsRemovedWithTheKindAndPatternTheTrackerHad(): void
    {
        $this->revision->revision = 9;

        $this->journal()->recordRemoval($this->tracker(7, 'cart_v*', StorageKind::LocalStorage));

        self::assertSame([[7, 'local_storage', 'cart_v*', 'removed', 9]], $this->written());
    }

    public function testATrackerWithoutAnIdIsNotJournaled(): void
    {
        $this->expectException(\LogicException::class);

        $this->journal()->recordSave(null, new TrackerFake('_ga'));
    }

    public function testPruningDeletesTheChangesOfEveryEarlierRevision(): void
    {
        $journal = $this->journal();
        $this->revision->revision = 2;
        $journal->recordSave(null, $this->tracker(1, '_a'));
        $this->revision->revision = 3;
        $journal->recordSave(null, $this->tracker(2, '_b'));
        $this->revision->revision = 4;
        $journal->recordSave(null, $this->tracker(3, '_c'));

        self::assertSame(2, $journal->prune());
        self::assertSame([[3, 'cookie', '_c', 'added', 4]], $this->written());
    }

    private function journal(): ChangeJournal
    {
        return new ChangeJournal($this->rows, $this->revision, new VisibleChange());
    }

    private function tracker(int $id, string $pattern, StorageKind $kind = StorageKind::Cookie): TrackerFake
    {
        return (new TrackerFake($pattern, $kind, id: $id))->setText(0, 'Counts visits', '1 year');
    }

    /**
     * @return list<array{0: int|null, 1: string, 2: string, 3: string, 4: int}>
     */
    private function written(): array
    {
        return array_map(
            static fn (array $row): array => [
                $row['tracker_id'],
                $row['storage_kind'],
                $row['pattern'],
                $row['change'],
                $row['revision'],
            ],
            $this->rows->rows
        );
    }
}
