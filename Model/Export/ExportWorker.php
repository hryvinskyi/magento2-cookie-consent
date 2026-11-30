<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export;

use Hryvinskyi\CookieConsent\Api\Data\RecordExportStatus;
use Hryvinskyi\CookieConsent\Api\RecordExportInterface;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Writes export files a batch at a time, within a time bound per run, and never two runs into one file
 *
 * A run takes the oldest queued export, or a running one whose run stopped without a word — no heartbeat for twice
 * the time bound — with one write guarded on what it read, so of two runs that read the same export only one takes
 * it. Every later write is guarded on the run's own last heartbeat; a run that finds the export taken from it stops.
 *
 * A new export gets a new file under a random name, opened with the byte-order mark and the header. So does an
 * export whose run stopped: that run may have left half a batch in its file, so the file is deleted and the export
 * written again from the newest record. Between batches the run reads the export again and stops at once when it
 * was cancelled or taken over, deleting the file unless the export may still use it. When the time bound is reached
 * the export goes back to the queue with its cursor, and the next run goes on below it. A batch that finds nothing
 * more ends the export: ready, offered for a day.
 *
 * A failure marks the export failed and deletes the partial file; the log gets the export's id, the failure's class
 * and its message, never a record's data. A run that loses its export deletes its file unless the export still
 * names that file and may still be written or fetched.
 *
 * @phpstan-import-type ExportRow from ExportJobRowsInterface
 */
class ExportWorker implements ExportWorkerInterface
{
    public const BATCH_SIZE = 1000;
    public const TIME_BOUND = 45;

    /**
     * @param ExportJobRowsInterface $rows
     * @param ExportFilesInterface $files
     * @param RecordBatchesInterface $batches
     * @param ExportFilters $filters
     * @param RecordCsv $csv
     * @param ExportJobMapper $mapper
     * @param ClockInterface $clock
     * @param LoggerInterface $logger
     * @param int $batchSize records read and written at a time
     * @param int $timeBound seconds a run goes on taking batches
     */
    public function __construct(
        private readonly ExportJobRowsInterface $rows,
        private readonly ExportFilesInterface $files,
        private readonly RecordBatchesInterface $batches,
        private readonly ExportFilters $filters,
        private readonly RecordCsv $csv,
        private readonly ExportJobMapper $mapper,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger,
        private readonly int $batchSize = self::BATCH_SIZE,
        private readonly int $timeBound = self::TIME_BOUND
    ) {
        if ($batchSize < 1 || $timeBound < 1) {
            throw new \InvalidArgumentException('An export run writes batches of 1 or more for 1 second or more.');
        }
    }

    /**
     * @inheritDoc
     */
    public function run(): void
    {
        $deadline = $this->clock->now()->getTimestamp() + $this->timeBound;
        while ($this->clock->now()->getTimestamp() < $deadline) {
            $row = $this->rows->claimable($this->clock->now()->getTimestamp() - 2 * $this->timeBound);
            // Nothing waits, or another run took the export first and is working the queue already.
            if ($row === null || !$this->work($row, $deadline)) {
                return;
            }
        }
    }

    /**
     * Take an export and write it until it ends, is lost or cancelled, or the run's time is up
     *
     * @param ExportRow $row
     * @param int $deadline
     * @return bool whether the run took the export
     */
    private function work(array $row, int $deadline): bool
    {
        $exportId = $row['export_id'];
        $status = $this->mapper->status($row);
        $held = $this->clock->now()->getTimestamp();
        if (!$this->rows->claim($exportId, $status, $row['updated_at'], $held)) {
            return false;
        }

        $file = $row['file'];
        try {
            $includeTest = $this->filters->decode($row['filters'])->includesTest();
            $cursor = $row['cursor_id'];
            $done = $row['done'];
            if ($file === null || $status === RecordExportStatus::Running) {
                if ($file !== null) {
                    $this->files->delete($file);
                }
                $file = $this->files->create();
                $this->files->append($file, $this->csv->opening($includeTest));
                $now = $this->clock->now()->getTimestamp();
                if (!$this->rows->startFile($exportId, $held, $file, $now)) {
                    $this->abandon($exportId, $file);

                    return true;
                }
                $held = $now;
                $cursor = null;
                $done = 0;
            }

            while (true) {
                if (!$this->stillHeld($exportId, $held)) {
                    $this->abandon($exportId, $file);

                    return true;
                }
                $now = $this->clock->now()->getTimestamp();
                if ($now >= $deadline) {
                    if (!$this->rows->release($exportId, $held, $now)) {
                        $this->abandon($exportId, $file);
                    }

                    return true;
                }

                $batch = $this->batches->batch($this->filters->decode($row['filters'], $cursor), $this->batchSize);
                $last = $batch['last'];
                if ($last === null) {
                    $now = $this->clock->now()->getTimestamp();
                    if (!$this->rows->finish($exportId, $held, $now, $now + RecordExportInterface::LINK_LIFETIME)) {
                        $this->abandon($exportId, $file);
                    }

                    return true;
                }
                $this->files->append($file, $this->csv->rows($batch['records'], $includeTest));
                $done += count($batch['records']);
                $cursor = $last;
                $now = $this->clock->now()->getTimestamp();
                if (!$this->rows->progress($exportId, $held, $done, $cursor, $now)) {
                    $this->abandon($exportId, $file);

                    return true;
                }
                $held = $now;
            }
        } catch (\Throwable $e) {
            $this->logger->error('A consent record export failed; its partial file is deleted.', [
                'export_id' => $exportId,
                'exception' => $e::class,
                'reason' => $e->getMessage(),
            ]);
            $this->rows->fail($exportId, $held, $this->clock->now()->getTimestamp());
            // Failed now, the export leaves its file to nobody; taken over meanwhile, it may still use it.
            if ($file !== null) {
                $this->abandon($exportId, $file);
            }
        }

        return true;
    }

    /**
     * Whether the export, read again, is still running under the run's last heartbeat: not cancelled, not taken over
     *
     * @param int $exportId
     * @param int $held
     * @return bool
     */
    private function stillHeld(int $exportId, int $held): bool
    {
        $row = $this->rows->byId($exportId);

        return $row !== null && $row['status'] === RecordExportStatus::Running->value && $row['updated_at'] === $held;
    }

    /**
     * Leave an export the run no longer holds, deleting the run's file unless the export may still use it
     *
     * The export may still use the file when it names it and is active or ready: another run took it over and has
     * not yet started a file of its own, or the export completed. A cancelled or failed export, one that names
     * another file, and one that is gone leave the file to nobody.
     *
     * @param int $exportId
     * @param string $file
     * @return void
     */
    private function abandon(int $exportId, string $file): void
    {
        $row = $this->rows->byId($exportId);
        $status = $row === null ? null : RecordExportStatus::tryFrom($row['status']);
        if ($row !== null
            && $row['file'] === $file
            && $status !== null
            && ($status->isActive() || $status === RecordExportStatus::Ready)
        ) {
            return;
        }
        $this->files->delete($file);
    }
}
