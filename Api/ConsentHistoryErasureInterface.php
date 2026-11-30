<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Exception\HistoryTooLongException;

/**
 * Erases the whole history of a consent id: every record of the chain the history shows, never one record of it
 *
 * The chain is walked as the history walks it — back through the replaced consents, forward through the earliest
 * record that claims each one, a later claimant not followed, a cycle stopped at the first id seen twice — but to
 * both ends, up to a bound of records in all. A longer history is refused and nothing is deleted.
 *
 * The erasure runs in one transaction: the chain is read with locking reads, so a decision recorded meanwhile that
 * claims one of its records waits for the commit, and then the records are deleted by primary key in batches.
 *
 * What it leaves, on purpose:
 * - the consent cookie in the visitor's browser: the next change from that browser is recorded as a new record that
 *   names an erased id as the one it replaces, and so starts a new, unconnected history;
 * - the daily statistics, which are history and are kept as the retention purge keeps them;
 * - the policy snapshots, which the retention purge removes once no record names them.
 *
 * Nothing is logged, and no consent id is written anywhere.
 *
 * @api
 */
interface ConsentHistoryErasureInterface
{
    /** The most records one erasure deletes */
    public const BOUND = 10000;

    /**
     * How many records an erasure of the consent id's history would delete now
     *
     * Upper case is lowered first; 0 for an id that is then not a lower-case UUID v4 or names no record.
     *
     * @param string $consentId
     * @return int
     * @throws HistoryTooLongException when the history holds more records than one erasure deletes
     */
    public function count(string $consentId): int;

    /**
     * Delete every record of the consent id's history, and answer how many were deleted
     *
     * Upper case is lowered first; 0 for an id that is then not a lower-case UUID v4 or names no record, so a
     * history erased already is not an error and a repeated request is harmless.
     *
     * @param string $consentId
     * @return int
     * @throws HistoryTooLongException when the history holds more records than one erasure deletes; nothing is
     *     deleted
     */
    public function erase(string $consentId): int;
}
