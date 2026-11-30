<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot;

/**
 * The stored snapshot rows, one per store and hash
 *
 * A row is written once and never changed. Every statement joins the transaction its connection is in.
 */
interface SnapshotRowsInterface
{
    /**
     * Whether the store has a row with this hash
     *
     * @param int $storeId
     * @param string $hash
     * @return bool
     */
    public function has(int $storeId, string $hash): bool;

    /**
     * Store a row, unless the store has one with this hash; finding one stored meanwhile is a success
     *
     * @param int $storeId
     * @param string $hash
     * @param int $revision
     * @param string $document
     * @return void
     */
    public function add(int $storeId, string $hash, int $revision, string $document): void;

    /**
     * The row of the store with this hash; null when there is none
     *
     * @param int $storeId
     * @param string $hash
     * @return array{revision: int, document: string, created_at: int}|null created_at in unix seconds
     */
    public function find(int $storeId, string $hash): ?array;
}
