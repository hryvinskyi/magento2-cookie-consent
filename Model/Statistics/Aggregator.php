<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Statistics;

use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Counts every consent record into the statistics exactly once, behind a watermark
 *
 * The watermark is the highest record id counted. Each batch is one transaction: it claims the watermark, which
 * holds the watermark's row lock until the transaction ends, reads the records above it in id order, counts the
 * leading part of them that the server recorded more than sixty seconds ago, adds the increments and moves the
 * watermark to the highest id it counted. It stops at the first younger record, so no record is passed over to be
 * counted later. A batch that dies half-way counts nothing, and the next one starts where it did. Deleting a record
 * later changes no number: the statistics are history. A test record — a decision made in test mode — is passed
 * over like a counted one, so the watermark moves past it, and adds nothing to any number.
 *
 * Why the sixty seconds make the watermark safe: a record id is handed out when its insert starts, before the row is
 * committed, so a row with a lower id can become visible a moment after a row with a higher one. Moving the
 * watermark past a lower id that is not visible yet would lose that record for good. A record, though, is written
 * by one statement outside any transaction, right after the server reads the time it stores as recorded_at; a row
 * still invisible behind one recorded more than a minute ago would have to have been inserting for most of that
 * minute, which is far beyond what one insert takes. So every record with a lower id than one older than sixty
 * seconds is already visible. This holds as long as the servers that record and the server that counts agree on
 * the time to well within a minute.
 *
 * Two runs never count the same record: the claim is the database's row lock, so a second run's batch waits until
 * the first one's commits and then reads the watermark that batch moved. This holds whatever lock backend the
 * platform is configured with. The counting lock taken before a run is only an optimisation: a run that does not get
 * it returns at once instead of waiting on the row, and a backend that lets two runs past it costs a wait, never a
 * count. A run counts at most a set number of batches; what is left goes on the next run.
 *
 * @phpstan-import-type FeedRow from RecordFeedInterface
 */
class Aggregator implements AggregatorInterface
{
    public const BATCH_SIZE = 5000;
    public const MAX_BATCHES = 20;

    /** How long ago the server must have recorded a record before it is counted, in seconds */
    public const SETTLE_SECONDS = 60;

    /**
     * @param RecordFeedInterface $feed
     * @param Tally $tally
     * @param StatisticsLedgerInterface $ledger
     * @param WatermarkInterface $watermark
     * @param AggregationLockInterface $lock
     * @param ClockInterface $clock
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly RecordFeedInterface $feed,
        private readonly Tally $tally,
        private readonly StatisticsLedgerInterface $ledger,
        private readonly WatermarkInterface $watermark,
        private readonly AggregationLockInterface $lock,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function aggregate(): int
    {
        if (!$this->lock->acquire()) {
            return 0;
        }
        try {
            $counted = $this->countBatches();
        } finally {
            $this->lock->release();
        }

        if ($counted > 0) {
            $this->logger->info('Cookie consent statistics counted new records.', ['records' => $counted]);
        }

        return $counted;
    }

    /**
     * Count batch after batch until one is not full of settled records, or the batch limit is reached
     *
     * @return int how many records were counted
     */
    private function countBatches(): int
    {
        $settledBefore = $this->clock->now()->getTimestamp() - self::SETTLE_SECONDS;
        $counted = 0;
        for ($batch = 0; $batch < self::MAX_BATCHES; $batch++) {
            $inBatch = $this->ledger->transactionally(fn (): int => $this->countBatch($settledBefore));
            $counted += $inBatch;
            if ($inBatch < self::BATCH_SIZE) {
                break;
            }
        }

        return $counted;
    }

    /**
     * Inside the batch's transaction: claim the watermark, count the settled records above it, move it past them
     *
     * @param int $settledBefore unix seconds; a record recorded at this second or later waits
     * @return int how many records were counted
     */
    private function countBatch(int $settledBefore): int
    {
        $records = $this->settled($this->feed->after($this->watermark->claim(), self::BATCH_SIZE), $settledBefore);
        if ($records === []) {
            return 0;
        }

        $increments = $this->tally->of(array_values(array_filter(
            $records,
            static fn (array $record): bool => !$record['is_test']
        )));
        $this->ledger->addDecisions($increments['decisions']);
        $this->ledger->addGrants($increments['grants']);
        $this->watermark->moveTo($records[count($records) - 1]['record_id']);

        return count($records);
    }

    /**
     * The leading records of a batch, in id order, up to the first one recorded too recently to count
     *
     * @param list<FeedRow> $batch
     * @param int $settledBefore unix seconds; a record recorded at this second or later waits
     * @return list<FeedRow>
     */
    private function settled(array $batch, int $settledBefore): array
    {
        $settled = [];
        foreach ($batch as $record) {
            if ($record['recorded_at'] >= $settledBefore) {
                break;
            }
            $settled[] = $record;
        }

        return $settled;
    }
}
