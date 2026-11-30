<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check\Factory;

use Hryvinskyi\CookieConsent\Model\Check\CheckOutcome;
use Hryvinskyi\CookieConsent\Model\Check\CheckRun;
use Hryvinskyi\CookieConsent\Model\Check\CheckRunFactory;
use Hryvinskyi\CookieConsent\Model\Check\CheckRunFactoryInterface;

/**
 * Delegates to the generated factory of the check run
 */
class CheckRunFactoryAdapter implements CheckRunFactoryInterface
{
    /**
     * @param CheckRunFactory $generated
     */
    public function __construct(private readonly CheckRunFactory $generated)
    {
    }

    /**
     * @inheritDoc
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
    ): CheckRun {
        return $this->generated->create([
            'storeId' => $storeId,
            'adminUserId' => $adminUserId,
            'tokenHash' => $tokenHash,
            'fingerprint' => $fingerprint,
            'model' => $model,
            'signal' => $signal,
            'pages' => $pages,
            'createdAt' => $createdAt,
        ]);
    }

    /**
     * @inheritDoc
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
    ): CheckRun {
        return $this->generated->create([
            'storeId' => $storeId,
            'adminUserId' => $adminUserId,
            'tokenHash' => $tokenHash,
            'fingerprint' => $fingerprint,
            'model' => $model,
            'signal' => $signal,
            'pages' => $pages,
            'createdAt' => $createdAt,
            'outcome' => $outcome,
            'position' => $position,
            'reports' => $reports,
            'server' => $server,
            'results' => $results,
            'error' => $error,
            'reportedAt' => $reportedAt,
            'finishedAt' => $finishedAt,
            'id' => $id,
        ]);
    }
}
