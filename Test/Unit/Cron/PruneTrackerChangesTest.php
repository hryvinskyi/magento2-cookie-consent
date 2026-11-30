<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Cron;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Cron\PruneTrackerChanges;
use Hryvinskyi\CookieConsent\Model\Tracker\ChangeJournal;
use Hryvinskyi\CookieConsent\Model\Tracker\VisibleChange;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyRevisionFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\ChangeJournalRowsFake;
use PHPUnit\Framework\TestCase;

/**
 * The daily job deletes the changes of every revision before the current one and keeps the current one's
 */
class PruneTrackerChangesTest extends TestCase
{
    public function testTheJobKeepsOnlyTheCurrentRevisionsChanges(): void
    {
        $rows = new ChangeJournalRowsFake();
        $rows->append(1, StorageKind::Cookie, '_a', TrackerChangeKind::Added, 2);
        $rows->append(2, StorageKind::Cookie, '_b', TrackerChangeKind::Edited, 3);

        (new PruneTrackerChanges(new ChangeJournal($rows, new PolicyRevisionFake(3), new VisibleChange())))->execute();

        self::assertSame(['_b'], array_column($rows->rows, 'pattern'));
    }
}
