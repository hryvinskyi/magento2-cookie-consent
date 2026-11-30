<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * The stored storefront check runs
 *
 * Only one run of a store runs at a time: adding a run stops every run of its store that still runs. A change to a
 * stored run is made under a lock on its row, in one transaction, so a report and the server's own inspection of
 * the same run never overwrite each other.
 */
interface CheckRunStoreInterface
{
    /**
     * Store a new run, stopping the store's running ones first
     *
     * @param CheckRun $run
     * @param int $now unix seconds
     * @return CheckRun the run, with its id
     */
    public function add(CheckRun $run, int $now): CheckRun;

    /**
     * The run under an id
     *
     * @param int $runId
     * @return CheckRun|null
     */
    public function find(int $runId): ?CheckRun;

    /**
     * Change the run under an id and store it; the change runs under the row's lock
     *
     * @param int $runId
     * @param callable(CheckRun):void $change
     * @return CheckRun|null the changed run; null when no run is stored under the id
     */
    public function update(int $runId, callable $change): ?CheckRun;

    /**
     * Change the run a token's hash names and store it; the change runs under the row's lock
     *
     * A change that throws leaves the run as it was.
     *
     * @param string $tokenHash 32 raw bytes
     * @param callable(CheckRun):void $change
     * @return CheckRun|null the changed run; null when no run has the hash
     */
    public function updateByToken(string $tokenHash, callable $change): ?CheckRun;

    /**
     * The newest finished run of a store
     *
     * @param int $storeId
     * @return CheckRun|null
     */
    public function latestFinished(int $storeId): ?CheckRun;

    /**
     * Delete the runs created before a moment, except the newest finished run of each store
     *
     * @param int $before unix seconds
     * @return int how many runs were deleted
     */
    public function prune(int $before): int;
}
