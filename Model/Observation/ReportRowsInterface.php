<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;

/**
 * The writes a sighting makes to the observation table
 *
 * None of them opens a transaction, and none fails on a name another request stored first: a report can arrive on
 * any request, and must neither poison a transaction its caller holds nor wait on one. A name is compared byte by
 * byte, case included.
 *
 * @phpstan-type EvictionCandidate array{observation_id: int, storage_kind: string, name: string, days_seen: int}
 */
interface ReportRowsInterface
{
    /**
     * Whether the connection is inside a transaction someone else opened
     *
     * @return bool
     */
    public function inTransaction(): bool;

    /**
     * Count a sighting of a stored name
     *
     * A day later than its last one adds a day seen and becomes its last day; server evidence replaces browser
     * evidence. Nothing else changes, its status included.
     *
     * @param StorageKind $kind
     * @param string $name
     * @param Evidence $evidence
     * @param string $day YYYY-MM-DD
     * @return bool whether the row changed; false when there is no such row or the sighting changes nothing
     */
    public function touch(StorageKind $kind, string $name, Evidence $evidence, string $day): bool;

    /**
     * Store a new waiting name, seen on one day
     *
     * @param StorageKind $kind
     * @param string $name
     * @param Evidence $evidence
     * @param string $day YYYY-MM-DD
     * @param string $path
     * @param string $initiator
     * @return bool false when the table already holds the name, which is left as it is
     */
    public function insert(
        StorageKind $kind,
        string $name,
        Evidence $evidence,
        string $day,
        string $path,
        string $initiator
    ): bool;

    /**
     * Delete the waiting row of the name; a row of another status stays
     *
     * @param StorageKind $kind
     * @param string $name
     * @return bool whether a row was deleted
     */
    public function removeWaiting(StorageKind $kind, string $name): bool;

    /**
     * How many waiting rows the table holds, of every storage kind
     *
     * @return int
     */
    public function countWaiting(): int;

    /**
     * The waiting row of the evidence a new name may push out
     *
     * Without a limit, the one seen on the fewest days, then last seen longest ago, then the lowest id. With a
     * limit, among the rows seen on no more days than it, the one last seen longest ago, then the lowest id.
     *
     * @param Evidence $evidence
     * @param int|null $maxDays the most days the row may have been seen on; null for any
     * @return EvictionCandidate|null null when no waiting row qualifies
     */
    public function evictable(Evidence $evidence, ?int $maxDays): ?array;

    /**
     * Delete the row if it is still waiting
     *
     * @param int $id
     * @return bool whether it was deleted
     */
    public function evict(int $id): bool;
}
