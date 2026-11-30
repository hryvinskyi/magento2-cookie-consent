<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Records;

use Hryvinskyi\CookieConsent\Api\Data\RecordExportInterface;

/**
 * One export of consent records as the Records page's export strip reads it
 *
 * `{"id": n, "status": "queued|running|ready|cancelled|failed", "total": n, "capped": bool, "done": n, "test": bool,
 * "fileName": "consent-records-….csv", "createdAt": unix seconds, "readyAt": unix seconds or null, "expiresAt": unix
 * seconds or null}`. Where the file lies on the server is never part of it.
 *
 * @phpstan-type ExportState array{
 *     id: int,
 *     status: string,
 *     total: int,
 *     capped: bool,
 *     done: int,
 *     test: bool,
 *     fileName: string,
 *     createdAt: int,
 *     readyAt: int|null,
 *     expiresAt: int|null
 * }
 */
class RecordExportPresenter
{
    /**
     * The export as the strip reads it
     *
     * @param RecordExportInterface $export
     * @return ExportState
     */
    public function export(RecordExportInterface $export): array
    {
        return [
            'id' => $export->getExportId(),
            'status' => $export->getStatus()->value,
            'total' => $export->getTotal(),
            'capped' => $export->isTotalCapped(),
            'done' => $export->getDone(),
            'test' => $export->includesTest(),
            'fileName' => $export->getFileName(),
            'createdAt' => $export->getCreatedAt(),
            'readyAt' => $export->getReadyAt(),
            'expiresAt' => $export->getExpiresAt(),
        ];
    }
}
