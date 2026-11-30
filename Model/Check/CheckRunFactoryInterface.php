<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * Creates storefront check runs: a new one, or one as it was stored
 *
 * @phpstan-import-type CheckObservation from CheckRun
 * @phpstan-import-type CheckServerPage from CheckRun
 * @phpstan-import-type CheckResult from CheckRun
 */
interface CheckRunFactoryInterface
{
    /**
     * A new running run that has taken no report
     *
     * @param int $storeId
     * @param int $adminUserId
     * @param string $tokenHash
     * @param string $fingerprint
     * @param string $model
     * @param bool $signal
     * @param list<string> $pages
     * @param int $createdAt
     * @return CheckRun
     */
    public function start(
        int $storeId,
        int $adminUserId,
        string $tokenHash,
        string $fingerprint,
        string $model,
        bool $signal,
        array $pages,
        int $createdAt
    ): CheckRun;

    /**
     * A run as it was stored
     *
     * @param int $id
     * @param int $storeId
     * @param int $adminUserId
     * @param string $tokenHash
     * @param string $fingerprint
     * @param string $model
     * @param bool $signal
     * @param list<string> $pages
     * @param int $createdAt
     * @param CheckOutcome $outcome
     * @param int $position
     * @param list<CheckObservation> $reports
     * @param list<CheckServerPage> $server
     * @param array<string,CheckResult> $results
     * @param string $error
     * @param int|null $reportedAt
     * @param int|null $finishedAt
     * @return CheckRun
     */
    public function restore(
        int $id,
        int $storeId,
        int $adminUserId,
        string $tokenHash,
        string $fingerprint,
        string $model,
        bool $signal,
        array $pages,
        int $createdAt,
        CheckOutcome $outcome,
        int $position,
        array $reports,
        array $server,
        array $results,
        string $error,
        ?int $reportedAt,
        ?int $finishedAt
    ): CheckRun;
}
