<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicySnapshotInterface;
use Hryvinskyi\CookieConsent\Api\Exception\SnapshotUnavailableException;

/**
 * The stored snapshots of what stores asked their visitors, one per store and hash
 *
 * A consent record names a policy hash; the snapshot stored under it is what proves which categories and wording
 * the visitor agreed to. The store is content-addressed: the same content always has the same hash, and a hash
 * is stored once per store.
 *
 * @api
 */
interface PolicySnapshotStoreInterface
{
    /**
     * Store what the store asks right now, unless it is stored already
     *
     * Builds the store's snapshot from its uncached sources and stores it if this store holds no snapshot with
     * that hash. Safe to repeat and to run at the same moment in two processes: finding the row stored already is
     * a success, and a stored row is never changed.
     *
     * It has exactly two callers: the step a policy change runs after an announced change is flushed, and the
     * job that reconciles what stores ask with what is stored (a language pack, a configuration value or a
     * translation that arrived without a save). There is no third: a snapshot stored from a storefront, REST or
     * GraphQL request would let any anonymous request write to this table, and the proof would depend on whoever
     * happened to visit first. A visitor whose page names a hash not stored yet is answered "retry later".
     *
     * @param int $storeId
     * @return string the hash
     * @throws SnapshotUnavailableException
     */
    public function ensure(int $storeId): string;

    /**
     * The policy a stored snapshot holds, carrying that hash, or null when this store has no snapshot with that hash
     *
     * A stored document that does not read back as a policy is logged as critical and answered as null.
     *
     * @param int $storeId
     * @param string $hash
     * @return PolicyInterface|null
     */
    public function policyFor(int $storeId, string $hash): ?PolicyInterface;

    /**
     * The stored snapshot, or null
     *
     * A hash that is not 64 lower-case hexadecimal characters is null without asking the database.
     *
     * @param int $storeId
     * @param string $hash
     * @return PolicySnapshotInterface|null
     */
    public function find(int $storeId, string $hash): ?PolicySnapshotInterface;
}
