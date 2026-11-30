<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake;

use Hryvinskyi\CookieConsent\Model\Check\CheckOutcome;
use Hryvinskyi\CookieConsent\Model\Check\CheckRun;
use Hryvinskyi\CookieConsent\Model\Check\CheckRunFactoryInterface;

/**
 * Builds the real run, as the container's factory would
 */
class CheckRunFactoryFake implements CheckRunFactoryInterface
{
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
        return new CheckRun($storeId, $adminUserId, $tokenHash, $fingerprint, $model, $signal, $pages, $createdAt);
    }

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
        return new CheckRun(
            $storeId,
            $adminUserId,
            $tokenHash,
            $fingerprint,
            $model,
            $signal,
            $pages,
            $createdAt,
            $outcome,
            $position,
            $reports,
            $server,
            $results,
            $error,
            $reportedAt,
            $finishedAt,
            $id
        );
    }
}
