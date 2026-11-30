<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

/**
 * The record rows by their record id, and the links between them that a consent id's history follows
 *
 * A link is a record's id, its consent id and the consent it says it replaced. Record ids rise with the server's
 * time, so the lowest id is the earliest record. Every statement joins the transaction its connection is in; a
 * locking read locks what it finds and, when it finds nothing, the gap where a matching row would go, so a row that
 * would match waits until the transaction ends.
 *
 * @phpstan-import-type RecordRow from RecordRowsInterface
 * @phpstan-type RecordLink array{record_id: int, consent_id: string, replaces_id: string|null}
 */
interface RecordChainRowsInterface
{
    /**
     * The link of the record stored under a consent id; null when there is none
     *
     * @param string $consentId
     * @param bool $lock whether to read with a lock, as the latest committed row
     * @return RecordLink|null
     */
    public function link(string $consentId, bool $lock = false): ?array;

    /**
     * The link of the earliest record that names the consent id as the one it replaced; null when none does
     *
     * @param string $consentId
     * @param bool $lock whether to read with a lock, as the latest committed row
     * @return RecordLink|null
     */
    public function claimant(string $consentId, bool $lock = false): ?array;

    /**
     * The rows stored under the record ids, keyed by record id; an id with no row is left out
     *
     * @param list<int> $recordIds
     * @return array<int, RecordRow>
     */
    public function rowsByIds(array $recordIds): array;

    /**
     * Delete the rows of the record ids
     *
     * @param list<int> $recordIds
     * @return int how many rows were deleted
     */
    public function deleteIds(array $recordIds): int;

    /**
     * Open a transaction on the record table's connection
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
