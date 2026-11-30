<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Revision;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;

/**
 * The stored history of policy revisions, one row each; the highest row is the current revision
 *
 * The storage hands out the numbers of appended rows: a new row gets the next one, higher than any it handed out
 * before and higher than any row stored under an exact number, also when the row it handed out last was rolled
 * back. A row is stored under an exact number only to write the installation's first row or to claim the number
 * right after a revision a caller saw. Every write joins the transaction its connection is in.
 */
interface RevisionHistoryInterface
{
    /**
     * The highest stored revision
     *
     * @return int|null null when the history is empty
     */
    public function highest(): ?int;

    /**
     * Store a row under this exact number, unless a row with it exists
     *
     * @param int $revision
     * @param RevisionCause $cause
     * @param string $detail
     * @return void
     */
    public function writeOnce(int $revision, RevisionCause $cause, string $detail): void;

    /**
     * Store a row under this exact number, and say whether this call stored it
     *
     * The number is the row's key, so two claims of one number cannot both succeed: a claim made while another
     * connection holds an uncommitted row with the number waits for that connection, and loses if it commits.
     *
     * @param int $revision
     * @param RevisionCause $cause
     * @param string $detail
     * @return bool false when a row with the number exists
     */
    public function claim(int $revision, RevisionCause $cause, string $detail): bool;

    /**
     * Store a row under the next number the storage hands out
     *
     * @param RevisionCause $cause
     * @param string $detail
     * @return int the number it was given
     */
    public function append(RevisionCause $cause, string $detail): int;

    /**
     * Remove the row with this number
     *
     * @param int $revision
     * @return void
     */
    public function remove(int $revision): void;

    /**
     * When the row with this number was written, in unix seconds
     *
     * @param int $revision
     * @return int|null null when no row has the number
     */
    public function raisedAt(int $revision): ?int;
}
