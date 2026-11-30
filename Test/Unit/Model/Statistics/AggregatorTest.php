<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics;

use Hryvinskyi\CookieConsent\Model\Statistics\Aggregator;
use Hryvinskyi\CookieConsent\Model\Statistics\Tally;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake\LedgerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake\LockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake\RecordFeedFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake\StepLog;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake\WatermarkFake;
use PHPUnit\Framework\TestCase;

/**
 * Each record is counted once: behind a watermark claimed inside the batch's transaction before anything is read,
 * only once it settled for sixty seconds, never past a record that has not, with the increments and the watermark's
 * move in that same transaction; a run that does not get the run lock returns at once
 */
class AggregatorTest extends TestCase
{
    private const NOW = 1794528000;

    /**
     * @var StepLog
     */
    private StepLog $log;
    /**
     * @var RecordFeedFake
     */
    private RecordFeedFake $feed;
    /**
     * @var WatermarkFake
     */
    private WatermarkFake $watermark;
    /**
     * @var LedgerFake
     */
    private LedgerFake $ledger;
    /**
     * @var LockFake
     */
    private LockFake $lock;
    /**
     * @var ClockFake
     */
    private ClockFake $clock;
    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->log = new StepLog();
        $this->feed = new RecordFeedFake();
        $this->feed->log = $this->log;
        $this->watermark = new WatermarkFake($this->log);
        $this->ledger = new LedgerFake($this->log, $this->watermark);
        $this->lock = new LockFake();
        $this->clock = new ClockFake(self::NOW);
        $this->logger = new LoggerFake();
    }

    public function testSettledRecordsAreCountedOnceAndTheWatermarkMovesToTheLastOne(): void
    {
        $this->feed->add(1, self::NOW - 3600, 'accept_all', 'necessary-statistics');
        $this->feed->add(2, self::NOW - 3000, 'reject_all', 'necessary');
        $this->feed->add(3, self::NOW - 2000, 'accept_all', 'necessary-statistics', 2);

        self::assertSame(3, $this->aggregator()->aggregate());
        self::assertSame(1, $this->ledger->transactions, 'A batch that is not full is the run\'s last.');
        self::assertSame(0, $this->aggregator()->aggregate(), 'A second run adds nothing.');

        self::assertSame(3, $this->watermark->value);
        self::assertSame(
            ['2026-11-12|1|accept_all' => 1, '2026-11-12|1|reject_all' => 1, '2026-11-12|2|accept_all' => 1],
            $this->ledger->decisions
        );
        self::assertSame(
            ['2026-11-12|1|necessary' => 2, '2026-11-12|1|statistics' => 1, '2026-11-12|2|necessary' => 1,
                '2026-11-12|2|statistics' => 1],
            $this->ledger->grants
        );
    }

    public function testATestRecordAddsNothingAndTheWatermarkMovesPastIt(): void
    {
        $this->feed->add(1, self::NOW - 3600, 'accept_all', 'necessary-statistics');
        $this->feed->add(2, self::NOW - 3000, 'reject_all', 'necessary', 1, true);

        $this->aggregator()->aggregate();

        self::assertSame(2, $this->watermark->value, 'The watermark moves past the test record.');
        self::assertSame(['2026-11-12|1|accept_all' => 1], $this->ledger->decisions);
        self::assertSame(['2026-11-12|1|necessary' => 1, '2026-11-12|1|statistics' => 1], $this->ledger->grants);
        self::assertSame(0, $this->aggregator()->aggregate(), 'The test record is not read again.');
    }

    public function testABatchOfTestRecordsOnlyMovesTheWatermark(): void
    {
        $this->feed->add(1, self::NOW - 3600, 'accept_all', 'necessary', 1, true);

        $this->aggregator()->aggregate();

        self::assertSame(1, $this->watermark->value);
        self::assertSame([], $this->ledger->decisions);
        self::assertSame([], $this->ledger->grants);
    }

    public function testEachBatchClaimsTheWatermarkInsideItsTransactionBeforeItReadsAndMovesItLast(): void
    {
        $this->feed->add(1, self::NOW - 600);

        $this->aggregator()->aggregate();

        self::assertSame(
            ['begin', 'claim', 'read', 'decisions', 'grants', 'move', 'commit'],
            $this->log->steps
        );
    }

    public function testABatchWithNothingToCountClaimsReadsAndWritesNothing(): void
    {
        $this->feed->add(1, self::NOW - 5);

        self::assertSame(0, $this->aggregator()->aggregate());

        self::assertSame(['begin', 'claim', 'read', 'commit'], $this->log->steps);
        self::assertSame([], $this->watermark->moves);
    }

    public function testARecordFromTheLastSixtySecondsWaitsAndIsCountedOnceItSettled(): void
    {
        $this->feed->add(1, self::NOW - 61);
        $this->feed->add(2, self::NOW - 60);

        self::assertSame(1, $this->aggregator()->aggregate());
        self::assertSame(1, $this->watermark->value);

        $this->clock->now = self::NOW + 1;
        self::assertSame(1, $this->aggregator()->aggregate());
        self::assertSame(2, $this->watermark->value);
        self::assertSame(0, $this->aggregator()->aggregate());
        self::assertSame(2, $this->ledger->totalDecisions());
    }

    public function testNoRecordIsPassedOverForAnOlderOneWithAHigherId(): void
    {
        $this->feed->add(1, self::NOW - 600);
        $this->feed->add(2, self::NOW - 5);
        $this->feed->add(3, self::NOW - 600);

        self::assertSame(1, $this->aggregator()->aggregate());
        self::assertSame(1, $this->watermark->value);

        $this->clock->now = self::NOW + 120;
        self::assertSame(2, $this->aggregator()->aggregate());
        self::assertSame(3, $this->watermark->value);
        self::assertSame(3, $this->ledger->totalDecisions());
    }

    public function testTheRunReadsAboveTheStoredWatermark(): void
    {
        $this->watermark->value = 2;
        $this->feed->add(1, self::NOW - 600);
        $this->feed->add(2, self::NOW - 600);
        $this->feed->add(3, self::NOW - 600);

        self::assertSame(1, $this->aggregator()->aggregate());
        self::assertSame([[2, Aggregator::BATCH_SIZE]], $this->feed->calls);
    }

    public function testARunCountsFullBatchesUpToItsBoundAndTheNextRunGoesOn(): void
    {
        $this->feed->generated = Aggregator::BATCH_SIZE * Aggregator::MAX_BATCHES + 7;
        $this->feed->generatedAt = self::NOW - 3600;

        self::assertSame(Aggregator::BATCH_SIZE * Aggregator::MAX_BATCHES, $this->aggregator()->aggregate());
        self::assertCount(Aggregator::MAX_BATCHES, $this->feed->calls);
        self::assertSame(Aggregator::BATCH_SIZE * Aggregator::MAX_BATCHES, $this->watermark->value);
        self::assertSame(Aggregator::MAX_BATCHES, $this->ledger->transactions);

        self::assertSame(7, $this->aggregator()->aggregate());
        self::assertSame(Aggregator::BATCH_SIZE * Aggregator::MAX_BATCHES + 7, $this->ledger->totalDecisions());
    }

    public function testABatchThatIsNotFullEndsTheRun(): void
    {
        $this->feed->add(1, self::NOW - 600);

        $this->aggregator()->aggregate();

        self::assertCount(1, $this->feed->calls);
    }

    public function testARunThatDiesAfterWritingLeavesTheNumbersAndTheWatermarkAsTheyWere(): void
    {
        $this->feed->add(1, self::NOW - 600);
        $this->feed->add(2, self::NOW - 600);
        $this->watermark->failAfterMove = true;

        try {
            $this->aggregator()->aggregate();
            self::fail('The failure was swallowed.');
        } catch (\RuntimeException $exception) {
            self::assertSame('The run died after moving the watermark.', $exception->getMessage());
        }

        self::assertSame([], $this->ledger->decisions);
        self::assertSame([], $this->ledger->grants);
        self::assertSame(0, $this->watermark->value);
        self::assertSame(1, $this->ledger->rollbacks);
        self::assertFalse($this->lock->held, 'The lock is released after a failure.');

        $this->watermark->failAfterMove = false;
        self::assertSame(2, $this->aggregator()->aggregate());
        self::assertSame(2, $this->ledger->totalDecisions());
    }

    public function testARunThatDoesNotGetTheLockCountsNothing(): void
    {
        $this->feed->add(1, self::NOW - 600);
        $this->lock->heldElsewhere = true;

        self::assertSame(0, $this->aggregator()->aggregate());
        self::assertSame([], $this->feed->calls);
        self::assertSame(0, $this->ledger->transactions);
        self::assertSame(0, $this->lock->releases, 'A lock not taken is not released.');
    }

    public function testTheLockIsTakenForTheRunAndReleasedAfterIt(): void
    {
        $this->feed->add(1, self::NOW - 600);

        $this->aggregator()->aggregate();

        self::assertFalse($this->lock->held);
        self::assertSame(1, $this->lock->releases);
    }

    public function testARunLogsTheCountOnlyAndNothingWhenItCountedNothing(): void
    {
        $this->aggregator()->aggregate();
        self::assertCount(0, $this->logger->records);

        $this->feed->add(1, self::NOW - 600, 'custom', 'necessary-marketing', 5);
        $this->aggregator()->aggregate();

        self::assertCount(1, $this->logger->records);
        self::assertSame(['records' => 1], $this->logger->records[0]['context']);
    }

    private function aggregator(): Aggregator
    {
        return new Aggregator(
            $this->feed,
            new Tally(),
            $this->ledger,
            $this->watermark,
            $this->lock,
            $this->clock,
            $this->logger
        );
    }
}
