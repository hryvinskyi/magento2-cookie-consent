<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake;

use Hryvinskyi\CookieConsent\Api\Data\RecordExportInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordExportStatus;
use Hryvinskyi\CookieConsent\Model\Export\ExportJob;
use Hryvinskyi\CookieConsent\Model\Export\RecordExportFactoryInterface;

/**
 * Builds the real export, as the container's factory would
 */
class RecordExportFactoryFake implements RecordExportFactoryInterface
{
    public function create(
        int $exportId,
        RecordExportStatus $status,
        int $total,
        bool $totalCapped,
        int $done,
        bool $includeTest,
        string $fileName,
        int $createdAt,
        ?int $readyAt,
        ?int $expiresAt
    ): RecordExportInterface {
        return new ExportJob(
            $exportId,
            $status,
            $total,
            $totalCapped,
            $done,
            $includeTest,
            $fileName,
            $createdAt,
            $readyAt,
            $expiresAt
        );
    }
}
