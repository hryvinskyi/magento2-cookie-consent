<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export;

use Hryvinskyi\CookieConsent\Api\Data\RecordExportStatus;

/**
 * The rows of the record exports, one per export
 *
 * Times are unix seconds. `updated_at` is a run's heartbeat and its hold on the export: a run claims an export with
 * one write guarded on the status and the `updated_at` it read, and every later write of that run is guarded on the
 * export still running under the `updated_at` the run wrote last. A guarded write that finds the export changed
 * under it changes nothing and answers false, so two runs never both write one export. Every write that a run guards
 * changes at least one more column than `updated_at`, so a write in the same second as the last still counts as made.
 *
 * @phpstan-type ExportRow array{
 *     export_id: int,
 *     admin_user_id: int,
 *     status: string,
 *     filters: string,
 *     total: int,
 *     total_capped: bool,
 *     done: int,
 *     cursor_id: int|null,
 *     file: string|null,
 *     created_at: int,
 *     updated_at: int,
 *     ready_at: int|null,
 *     expires_at: int|null
 * }
 */
interface ExportJobRowsInterface
{
    /**
     * Insert a queued export with nothing written yet
     *
     * @param int $adminUserId
     * @param string $filters the filters as JSON
     * @param int $total
     * @param bool $totalCapped
     * @param int $now
     * @return int the new export's id
     */
    public function insert(int $adminUserId, string $filters, int $total, bool $totalCapped, int $now): int;

    /**
     * The row of an export
     *
     * @param int $exportId
     * @return ExportRow|null
     */
    public function byId(int $exportId): ?array;

    /**
     * The person's newest queued or running export
     *
     * @param int $adminUserId
     * @param bool $lock read with a lock, so that a second start by the same person waits until the transaction ends
     * @return ExportRow|null
     */
    public function active(int $adminUserId, bool $lock = false): ?array;

    /**
     * The person's newest export, whatever its status
     *
     * @param int $adminUserId
     * @return ExportRow|null
     */
    public function latest(int $adminUserId): ?array;

    /**
     * The oldest export a run may take: queued, or running with its last heartbeat before the given time
     *
     * @param int $staleBefore
     * @return ExportRow|null
     */
    public function claimable(int $staleBefore): ?array;

    /**
     * Take an export for a run: running, its heartbeat now, if it still has the status and heartbeat read
     *
     * @param int $exportId
     * @param RecordExportStatus $seenStatus
     * @param int $seenUpdatedAt
     * @param int $now
     * @return bool whether the run holds the export now
     */
    public function claim(int $exportId, RecordExportStatus $seenStatus, int $seenUpdatedAt, int $now): bool;

    /**
     * Point a held export at a new file, with nothing written yet
     *
     * @param int $exportId
     * @param int $heldAt the heartbeat the run wrote last
     * @param string $file
     * @param int $now
     * @return bool whether the run still held the export
     */
    public function startFile(int $exportId, int $heldAt, string $file, int $now): bool;

    /**
     * Store how far a held export has been written
     *
     * @param int $exportId
     * @param int $heldAt the heartbeat the run wrote last
     * @param int $done
     * @param int $cursor the last record id written
     * @param int $now
     * @return bool whether the run still held the export
     */
    public function progress(int $exportId, int $heldAt, int $done, int $cursor, int $now): bool;

    /**
     * Hand a held export back to the queue, for the next run to go on from its cursor
     *
     * @param int $exportId
     * @param int $heldAt the heartbeat the run wrote last
     * @param int $now
     * @return bool whether the run still held the export
     */
    public function release(int $exportId, int $heldAt, int $now): bool;

    /**
     * Mark a held export ready, offered until it expires
     *
     * @param int $exportId
     * @param int $heldAt the heartbeat the run wrote last
     * @param int $now
     * @param int $expiresAt
     * @return bool whether the run still held the export
     */
    public function finish(int $exportId, int $heldAt, int $now, int $expiresAt): bool;

    /**
     * Mark a held export failed
     *
     * @param int $exportId
     * @param int $heldAt the heartbeat the run wrote last
     * @param int $now
     * @return bool whether the run still held the export
     */
    public function fail(int $exportId, int $heldAt, int $now): bool;

    /**
     * Mark the person's export cancelled if it is queued or running
     *
     * @param int $exportId
     * @param int $adminUserId
     * @param int $now
     * @return bool whether it was active and is cancelled now
     */
    public function cancel(int $exportId, int $adminUserId, int $now): bool;

    /**
     * The ready exports whose file expired at or before the given time
     *
     * @param int $now
     * @return list<ExportRow>
     */
    public function expired(int $now): array;

    /**
     * The final exports whose last change was before the given time
     *
     * @param int $before
     * @return list<ExportRow>
     */
    public function finishedBefore(int $before): array;

    /**
     * Every file name a row names
     *
     * @return list<string>
     */
    public function files(): array;

    /**
     * Delete the rows of exports
     *
     * @param list<int> $exportIds
     * @return int how many rows were deleted
     */
    public function deleteIds(array $exportIds): int;

    /**
     * Open a transaction on the table's connection
     *
     * @return void
     */
    public function openTransaction(): void;

    /**
     * Commit the transaction opened last
     *
     * @return void
     */
    public function commitTransaction(): void;

    /**
     * Roll back the transaction opened last
     *
     * @return void
     */
    public function rollBackTransaction(): void;
}
