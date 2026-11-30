<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * The rows of the storefront check runs, one per run
 *
 * Times are unix seconds. A locked read holds the row until the transaction it runs in ends, so two requests that
 * change one run take turns.
 *
 * @phpstan-type CheckRunRow array{
 *     run_id: int,
 *     store_id: int,
 *     admin_user_id: int,
 *     token_hash: string,
 *     status: string,
 *     stage: string,
 *     fingerprint: string,
 *     observations: string,
 *     results: string,
 *     created_at: int,
 *     reported_at: int|null,
 *     finished_at: int|null
 * }
 */
interface CheckRunRowsInterface
{
    /**
     * Insert a row without its id
     *
     * @param array<string,int|string|null> $row
     * @return int the new row's id
     */
    public function insert(array $row): int;

    /**
     * Write a row's columns
     *
     * @param int $runId
     * @param array<string,int|string|null> $row
     * @return void
     */
    public function write(int $runId, array $row): void;

    /**
     * The row under an id
     *
     * @param int $runId
     * @param bool $lock read it for an update
     * @return CheckRunRow|null
     */
    public function byId(int $runId, bool $lock): ?array;

    /**
     * The row under a token's hash
     *
     * @param string $tokenHash 32 raw bytes
     * @param bool $lock read it for an update
     * @return CheckRunRow|null
     */
    public function byTokenHash(string $tokenHash, bool $lock): ?array;

    /**
     * Mark every run of a store stored as running as stopped
     *
     * @param int $storeId
     * @param int $now unix seconds
     * @return void
     */
    public function stopRunning(int $storeId, int $now): void;

    /**
     * The newest finished row of a store
     *
     * @param int $storeId
     * @return CheckRunRow|null
     */
    public function latestFinished(int $storeId): ?array;

    /**
     * Delete the rows created before a moment, except the newest finished row of each store
     *
     * @param int $before unix seconds
     * @return int how many rows were deleted
     */
    public function prune(int $before): int;

    /**
     * Run work in one transaction: committed when it returns, rolled back when it throws
     *
     * @template T
     * @param callable():T $work
     * @return T
     */
    public function transactional(callable $work): mixed;
}
