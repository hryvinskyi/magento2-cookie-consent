<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

/**
 * The writes a person's act makes to the observation table, and the transaction a classification runs in
 *
 * Each status change names the status it starts from, so two acts racing on one row cannot both apply: the second
 * finds nothing to change. A change into declared or ignored stamps the row with who decided and when; a change
 * back to waiting clears the stamp.
 */
interface StatusRowsInterface
{
    /**
     * Open a transaction on the connection the observation and tracker tables share; it nests in an open one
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

    /**
     * Waiting → declared as the tracker with this id, stamped
     *
     * @param int $id
     * @param int $trackerId
     * @param DecisionStamp $stamp
     * @return bool whether the row changed; false when it is gone or not waiting
     */
    public function markDeclared(int $id, int $trackerId, DecisionStamp $stamp): bool;

    /**
     * Waiting → ignored, stamped, and barred from automatic declaration
     *
     * @param int $id
     * @param DecisionStamp $stamp
     * @return bool whether the row changed; false when it is gone or not waiting
     */
    public function markIgnored(int $id, DecisionStamp $stamp): bool;

    /**
     * Ignored → waiting, the stamp cleared; the bar stays
     *
     * @param int $id
     * @return bool whether the row changed; false when it is gone or not ignored
     */
    public function markRestored(int $id): bool;

    /**
     * Stamp the observation declared as this tracker again: a person reviewed the tracker
     *
     * Changes nothing when no observation is declared as the tracker. Call it in the transaction that saves the
     * tracker reviewed.
     *
     * @param int $trackerId
     * @param DecisionStamp $stamp
     * @return void
     */
    public function stampDeclaredAs(int $trackerId, DecisionStamp $stamp): void;

    /**
     * The id of the observation declared as the tracker, while the tracker is not reviewed; null for none
     *
     * Locks the observation's row and the tracker's until the transaction ends, so a review, an undo or a
     * declaration racing on either waits for this one. Call it inside an open transaction.
     *
     * @param int $trackerId
     * @return int|null
     */
    public function lockDeclaredAs(int $trackerId): ?int;

    /**
     * Declared as this tracker → waiting, without a tracker or a stamp, and barred from automatic declaration
     *
     * The link is cleared here, before the tracker it names is deleted, because the row is found by it.
     *
     * @param int $id
     * @param int $trackerId
     * @return bool whether the row changed; false when it is gone or no longer declared as this tracker
     */
    public function markReopened(int $id, int $trackerId): bool;

    /**
     * Delete the row if it is still waiting
     *
     * @param int $id
     * @return bool whether it was deleted
     */
    public function deleteWaiting(int $id): bool;
}
