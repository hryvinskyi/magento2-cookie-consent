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
 * Turns an export's row into the export handed out, and names the file it is offered under
 *
 * @phpstan-import-type ExportRow from ExportJobRowsInterface
 */
class ExportJobMapper
{
    private const FILE_NAME = 'consent-records-%s.csv';

    /**
     * @param RecordExportFactoryInterface $exports
     * @param ExportFilters $filters
     */
    public function __construct(
        private readonly RecordExportFactoryInterface $exports,
        private readonly ExportFilters $filters
    ) {
    }

    /**
     * The export a row holds
     *
     * @param ExportRow $row
     * @return RecordExportInterface
     * @throws \UnexpectedValueException when the row names a status that does not exist or holds broken filters
     */
    public function toExport(array $row): RecordExportInterface
    {
        return $this->exports->create(
            $row['export_id'],
            $this->status($row),
            $row['total'],
            $row['total_capped'],
            $row['done'],
            $this->filters->decode($row['filters'])->includesTest(),
            $this->fileName($row['created_at']),
            $row['created_at'],
            $row['ready_at'],
            $row['expires_at']
        );
    }

    /**
     * The status a row holds
     *
     * @param ExportRow $row
     * @return RecordExportStatus
     * @throws \UnexpectedValueException when the row names a status that does not exist
     */
    public function status(array $row): RecordExportStatus
    {
        return RecordExportStatus::tryFrom($row['status'])
            ?? throw new \UnexpectedValueException('A stored export names an unknown status.');
    }

    /**
     * The name an export's file is offered under: the UTC date the export was asked for
     *
     * @param int $createdAt
     * @return string
     */
    public function fileName(int $createdAt): string
    {
        return sprintf(self::FILE_NAME, gmdate('Y-m-d', $createdAt));
    }
}
