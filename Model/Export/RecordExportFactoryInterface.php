<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export;

use Hryvinskyi\CookieConsent\Api\Data\RecordExportInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordExportStatus;

/**
 * Creates the exports handed out
 */
interface RecordExportFactoryInterface
{
    /**
     * An export as it stands
     *
     * @param int $exportId
     * @param RecordExportStatus $status
     * @param int $total
     * @param bool $totalCapped
     * @param int $done
     * @param bool $includeTest
     * @param string $fileName
     * @param int $createdAt
     * @param int|null $readyAt
     * @param int|null $expiresAt
     * @return RecordExportInterface
     */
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
    ): RecordExportInterface;
}
