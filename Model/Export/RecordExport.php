<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export;

use Hryvinskyi\CookieConsent\Api\ConsentRecordSearchInterface;
use Hryvinskyi\CookieConsent\Api\Data\ExportFileInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordExportInterface as RecordExportDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordExportStatus;
use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;
use Hryvinskyi\CookieConsent\Api\RecordExportInterface;
use Hryvinskyi\CookieConsent\Api\RecordQueryFactoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Psr\Clock\ClockInterface;

/**
 * Starts, reports on, cancels and hands out a person's record exports; the background run writes the files
 *
 * The total is counted once, through the published record search, before the export is stored. A start first looks
 * for the person's active export without a lock, so the common repeat costs no count; it looks again with a lock
 * just before it inserts, so two starts at once still leave one active export. An export that is not the caller's is
 * answered exactly as one that does not exist.
 *
 * @phpstan-import-type ExportRow from ExportJobRowsInterface
 */
class RecordExport implements RecordExportInterface
{
    /**
     * @param ExportJobRowsInterface $rows
     * @param ExportFilesInterface $files
     * @param ConsentRecordSearchInterface $search
     * @param RecordQueryFactoryInterface $queries
     * @param ExportFilters $filters
     * @param ExportJobMapper $mapper
     * @param ExportFileFactoryInterface $exportFiles
     * @param ClockInterface $clock
     */
    public function __construct(
        private readonly ExportJobRowsInterface $rows,
        private readonly ExportFilesInterface $files,
        private readonly ConsentRecordSearchInterface $search,
        private readonly RecordQueryFactoryInterface $queries,
        private readonly ExportFilters $filters,
        private readonly ExportJobMapper $mapper,
        private readonly ExportFileFactoryInterface $exportFiles,
        private readonly ClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function start(RecordQueryInterface $filters, int $adminUserId): RecordExportDataInterface
    {
        $active = $this->rows->active($adminUserId);
        if ($active !== null) {
            return $this->mapper->toExport($active);
        }

        $counted = $this->search->search($this->queries->create(
            1,
            $filters->includesTest(),
            $filters->getFrom(),
            $filters->getTo(),
            $filters->getStoreId(),
            $filters->getMethod()
        ));
        $json = $this->filters->encode($filters);

        $this->rows->openTransaction();
        try {
            $active = $this->rows->active($adminUserId, true);
            $exportId = $active === null
                ? $this->rows->insert(
                    $adminUserId,
                    $json,
                    $counted->getTotal(),
                    $counted->isTotalCapped(),
                    $this->clock->now()->getTimestamp()
                )
                : $active['export_id'];
            $this->rows->commitTransaction();
        } catch (\Throwable $e) {
            $this->rows->rollBackTransaction();
            throw $e;
        }

        return $this->get($exportId, $adminUserId);
    }

    /**
     * @inheritDoc
     */
    public function get(int $exportId, int $adminUserId): RecordExportDataInterface
    {
        return $this->mapper->toExport($this->own($exportId, $adminUserId));
    }

    /**
     * @inheritDoc
     */
    public function latest(int $adminUserId): ?RecordExportDataInterface
    {
        $row = $this->rows->latest($adminUserId);
        if ($row === null) {
            return null;
        }
        $export = $this->mapper->toExport($row);
        if ($export->getStatus() === RecordExportStatus::Cancelled || $this->expired($export)) {
            return null;
        }

        return $export;
    }

    /**
     * @inheritDoc
     */
    public function cancel(int $exportId, int $adminUserId): void
    {
        $this->own($exportId, $adminUserId);
        if (!$this->rows->cancel($exportId, $adminUserId, $this->clock->now()->getTimestamp())) {
            return;
        }
        // Read again: a run may have started the file since the row was read above.
        $file = $this->rows->byId($exportId)['file'] ?? null;
        if ($file !== null) {
            $this->files->delete($file);
        }
    }

    /**
     * @inheritDoc
     */
    public function open(int $exportId, int $adminUserId): ExportFileInterface
    {
        $row = $this->own($exportId, $adminUserId);
        $export = $this->mapper->toExport($row);
        $file = $row['file'];
        if ($export->getStatus() !== RecordExportStatus::Ready
            || $this->expired($export)
            || $file === null
            || !$this->files->exists($file)
        ) {
            throw new NoSuchEntityException(__('The export with ID "%1" does not exist.', $exportId));
        }

        return $this->exportFiles->create($this->files->path($file), $export->getFileName());
    }

    /**
     * Whether a ready export's file is no longer offered
     *
     * @param RecordExportDataInterface $export
     * @return bool
     */
    private function expired(RecordExportDataInterface $export): bool
    {
        $expiresAt = $export->getExpiresAt();

        return $export->getStatus() === RecordExportStatus::Ready
            && ($expiresAt === null || $expiresAt <= $this->clock->now()->getTimestamp());
    }

    /**
     * The row of the person's export
     *
     * @param int $exportId
     * @param int $adminUserId
     * @return ExportRow
     * @throws NoSuchEntityException when there is none, or it belongs to someone else
     */
    private function own(int $exportId, int $adminUserId): array
    {
        $row = $this->rows->byId($exportId);
        if ($row === null || $row['admin_user_id'] !== $adminUserId) {
            throw new NoSuchEntityException(__('The export with ID "%1" does not exist.', $exportId));
        }

        return $row;
    }
}
