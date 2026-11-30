<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;

/**
 * The stored rows of the tracker change journal
 *
 * A row is written on the connection the tracker tables live on, so it joins whatever transaction the tracker
 * write runs in. The journal has no foreign key to the trackers: a removal outlives the tracker it records.
 */
interface ChangeJournalRowsInterface
{
    /**
     * Write one change; the time is the database's own
     *
     * @param int|null $trackerId
     * @param StorageKind $kind
     * @param string $pattern
     * @param TrackerChangeKind $change
     * @param int $revision the policy revision current when the change was made
     * @return void
     */
    public function append(
        ?int $trackerId,
        StorageKind $kind,
        string $pattern,
        TrackerChangeKind $change,
        int $revision
    ): void;

    /**
     * Every change made under the revision, in the order they were written
     *
     * @param int $revision
     * @return list<array{tracker_id: int|null, storage_kind: string, pattern: string, change: string,
     *     changed_at: int}> the time in seconds since the epoch
     */
    public function madeUnder(int $revision): array;

    /**
     * Delete every change made under a revision lower than this one
     *
     * @param int $revision
     * @return int how many changes were deleted
     */
    public function pruneBefore(int $revision): int;
}
