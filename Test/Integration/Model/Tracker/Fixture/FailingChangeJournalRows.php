<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Tracker\Fixture;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Model\Tracker\ChangeJournalRowsInterface;

/**
 * A change journal whose every write fails, as a full disk or a lost table would make it
 */
class FailingChangeJournalRows implements ChangeJournalRowsInterface
{
    public function append(
        ?int $trackerId,
        StorageKind $kind,
        string $pattern,
        TrackerChangeKind $change,
        int $revision
    ): void {
        throw new \RuntimeException('The change journal cannot be written.');
    }

    public function madeUnder(int $revision): array
    {
        return [];
    }

    public function pruneBefore(int $revision): int
    {
        return 0;
    }
}
