<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

use Hryvinskyi\CookieConsent\Model\Config\RecordRetentionInterface;
use Hryvinskyi\CookieConsent\Model\Record\Purge\PurgeRowsInterface;
use Hryvinskyi\CookieConsent\Model\Record\Purge\RecordPurgerInterface;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Deletes, in bounded batches, the proof that is old enough to go, and nothing that is still needed
 *
 * - A record goes once the server recorded it more than the retention ago. The retention is read from the
 *   retention reader and from nowhere else, and that reader never answers less than the longest a consent can
 *   live, so no record is deleted while the consent it proves can still be in use.
 * - A snapshot goes once it was first stored more than the retention ago and no remaining record of its store
 *   names it. The records go first, so a snapshot whose last record goes in a run goes in the same run.
 * - A store's newest snapshot always stays, old and unnamed or not: it is what the store asks today, and the next
 *   record may name it.
 *
 * Each kind of deletion runs at most a set number of batches a run, so a run stays short whatever the tables hold;
 * what is left goes on the next run. A run logs how many of each it deleted, and nothing else.
 */
class RecordPurger implements RecordPurgerInterface
{
    public const BATCH_SIZE = 1000;
    public const MAX_BATCHES = 100;

    private const SECONDS_PER_DAY = 86400;

    /**
     * @param PurgeRowsInterface $rows
     * @param RecordRetentionInterface $retention
     * @param ClockInterface $clock
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly PurgeRowsInterface $rows,
        private readonly RecordRetentionInterface $retention,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function purge(): array
    {
        $before = $this->clock->now()->getTimestamp() - $this->retention->getRetentionDays() * self::SECONDS_PER_DAY;

        $records = $this->inBatches(
            fn (): int => $this->rows->deleteRecordsBefore($before, self::BATCH_SIZE)
        );
        $snapshots = $this->inBatches(
            fn (): int => $this->rows->deleteOrphanSnapshotsBefore($before, self::BATCH_SIZE)
        );

        $this->logger->info(
            'Cookie consent purge deleted old records and unused snapshots.',
            ['records' => $records, 'snapshots' => $snapshots]
        );

        return ['records' => $records, 'snapshots' => $snapshots];
    }

    /**
     * Run a batch until one deletes less than a full batch, or the batch limit is reached
     *
     * @param callable():int $batch
     * @return int how many were deleted
     */
    private function inBatches(callable $batch): int
    {
        $deleted = 0;
        for ($run = 0; $run < self::MAX_BATCHES; $run++) {
            $count = $batch();
            $deleted += $count;
            if ($count < self::BATCH_SIZE) {
                break;
            }
        }

        return $deleted;
    }
}
