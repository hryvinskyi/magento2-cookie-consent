<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

/**
 * The stored record rows, one per consent id
 *
 * A row is inserted once and never changed. Every statement joins the transaction its connection is in. Times are
 * unix seconds on both sides; granted codes are one string, joined by `-`. The source is a decision source's value as
 * stored, and the page a bare path or empty.
 *
 * @phpstan-type RecordRow array{
 *     consent_id: string,
 *     replaces_id: string|null,
 *     store_id: int,
 *     policy_hash: string,
 *     revision: int,
 *     method: string,
 *     granted_codes: string,
 *     decided_at: int,
 *     recorded_at: int,
 *     ip: string|null,
 *     user_agent: string,
 *     is_test: int<0, 1>,
 *     source: string,
 *     page: string
 * }
 */
interface RecordRowsInterface
{
    /**
     * Insert the row unless a row with its consent id exists, in one statement
     *
     * @param RecordRow $row
     * @return bool whether this call inserted it
     */
    public function insertUnlessPresent(array $row): bool;

    /**
     * The row stored under a consent id; null when there is none
     *
     * A locking read sees the row another connection committed after this connection's transaction began, which
     * a plain read inside that transaction would not.
     *
     * @param string $consentId
     * @param bool $lock whether to read with a lock, as the latest committed row
     * @return RecordRow|null
     */
    public function find(string $consentId, bool $lock = false): ?array;

    /**
     * Delete the row stored under a consent id
     *
     * @param string $consentId
     * @return bool whether a row was deleted
     */
    public function remove(string $consentId): bool;
}
