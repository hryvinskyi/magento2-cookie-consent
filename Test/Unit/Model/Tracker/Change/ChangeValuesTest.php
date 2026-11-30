<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Change;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Model\Tracker\Change\ChangeSet;
use Hryvinskyi\CookieConsent\Model\Tracker\Change\TrackerChange;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerEditorRow;
use PHPUnit\Framework\TestCase;

/**
 * A change value cannot be built in a state no journal can net to
 */
class ChangeValuesTest extends TestCase
{
    public function testARemovedTrackerCarriesNoId(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new TrackerChange(3, StorageKind::Cookie, '_ga', TrackerChangeKind::Removed, new \DateTimeImmutable());
    }

    public function testAnAddedTrackerCarriesItsId(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new TrackerChange(null, StorageKind::Cookie, '_ga', TrackerChangeKind::Added, new \DateTimeImmutable());
    }

    public function testARevisionStartsAtOne(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ChangeSet(0);
    }

    public function testATrackerHasOneNetChange(): void
    {
        $at = new \DateTimeImmutable();

        $this->expectException(\InvalidArgumentException::class);

        new ChangeSet(2, [
            new TrackerChange(3, StorageKind::Cookie, '_ga', TrackerChangeKind::Added, $at),
            new TrackerChange(3, StorageKind::Cookie, '_ga', TrackerChangeKind::Edited, $at),
        ]);
    }

    public function testRemovedTrackersOfOnePatternMayBeListedTwice(): void
    {
        $at = new \DateTimeImmutable();
        $set = new ChangeSet(2, [
            new TrackerChange(null, StorageKind::Cookie, '_ga', TrackerChangeKind::Removed, $at),
            new TrackerChange(null, StorageKind::Cookie, '_ga', TrackerChangeKind::Removed, $at),
        ]);

        self::assertSame(2, $set->count(TrackerChangeKind::Removed));
    }

    public function testAListedTrackerIsNeverMarkedRemoved(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new TrackerEditorRow(
            1,
            '_ga',
            StorageKind::Cookie,
            'statistics',
            '',
            '',
            false,
            'manual',
            null,
            true,
            'hand',
            new \DateTimeImmutable(),
            '',
            '',
            false,
            false,
            null,
            null,
            TrackerChangeKind::Removed
        );
    }

    public function testAListedTrackerNeedsATextExactlyWhenItHasNoneOfItsOwn(): void
    {
        self::assertFalse($this->row(true)->needsText());
        self::assertTrue($this->row(false)->needsText());
    }

    private function row(bool $ownText): TrackerEditorRow
    {
        $at = new \DateTimeImmutable();

        return new TrackerEditorRow(
            1,
            '_a',
            StorageKind::Cookie,
            'statistics',
            '',
            '',
            false,
            'manual',
            null,
            true,
            'hand',
            $at,
            '',
            '',
            $ownText,
            false
        );
    }
}
