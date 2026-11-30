<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Purge;

use Hryvinskyi\CookieConsent\Model\Record\RecordPurger;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Purge\Fake\PurgeRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Purge\Fake\RetentionFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake\ClockFake;
use PHPUnit\Framework\TestCase;

/**
 * The purge deletes what the retention reader says is old enough, records before snapshots, in bounded batches,
 * and logs counts only
 */
class RecordPurgerTest extends TestCase
{
    private const NOW = 1794528000;
    private const DAY = 86400;

    /**
     * @var PurgeRowsFake
     */
    private PurgeRowsFake $rows;
    /**
     * @var RetentionFake
     */
    private RetentionFake $retention;
    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->rows = new PurgeRowsFake();
        $this->retention = new RetentionFake(400);
        $this->logger = new LoggerFake();
    }

    public function testNothingYoungerThanTheRetentionIsSelected(): void
    {
        $this->rows->records = [
            self::NOW - 400 * self::DAY - 1,
            self::NOW - 400 * self::DAY,
            self::NOW - 399 * self::DAY,
            self::NOW - 1200 * self::DAY,
        ];
        $this->rows->orphanSnapshots = [self::NOW - 401 * self::DAY, self::NOW - 10 * self::DAY];

        self::assertSame(['records' => 2, 'snapshots' => 1], $this->purger()->purge());

        self::assertSame([self::NOW - 400 * self::DAY, self::NOW - 399 * self::DAY], $this->rows->records);
        self::assertSame([self::NOW - 10 * self::DAY], $this->rows->orphanSnapshots);
        self::assertSame(
            [
                ['records', self::NOW - 400 * self::DAY, RecordPurger::BATCH_SIZE],
                ['snapshots', self::NOW - 400 * self::DAY, RecordPurger::BATCH_SIZE],
            ],
            $this->rows->calls
        );
    }

    public function testTheRetentionComesFromTheRetentionReaderOnce(): void
    {
        $this->retention->days = 1095;

        $this->purger()->purge();

        self::assertSame(1, $this->retention->reads);
        self::assertSame(self::NOW - 1095 * self::DAY, $this->rows->calls[0][1]);
    }

    public function testRecordsGoBeforeSnapshots(): void
    {
        $this->purger()->purge();

        self::assertSame(['records', 'snapshots'], array_column($this->rows->calls, 0));
    }

    public function testEachKindStopsAtItsBatchBoundAndTheNextRunGoesOn(): void
    {
        $old = self::NOW - 2000 * self::DAY;
        $this->rows->records = array_fill(0, RecordPurger::BATCH_SIZE * RecordPurger::MAX_BATCHES + 5, $old);
        $this->rows->orphanSnapshots = array_fill(0, RecordPurger::BATCH_SIZE * RecordPurger::MAX_BATCHES + 3, $old);

        self::assertSame(
            [
                'records' => RecordPurger::BATCH_SIZE * RecordPurger::MAX_BATCHES,
                'snapshots' => RecordPurger::BATCH_SIZE * RecordPurger::MAX_BATCHES,
            ],
            $this->purger()->purge()
        );
        self::assertCount(RecordPurger::MAX_BATCHES * 2, $this->rows->calls);

        self::assertSame(['records' => 5, 'snapshots' => 3], $this->purger()->purge());
    }

    public function testABatchThatIsNotFullEndsItsKind(): void
    {
        $this->rows->records = [self::NOW - 2000 * self::DAY];

        $this->purger()->purge();

        self::assertSame(['records', 'snapshots'], array_column($this->rows->calls, 0));
    }

    public function testARunLogsHowManyOfEachItDeletedAndNothingElse(): void
    {
        $this->rows->records = [self::NOW - 2000 * self::DAY, self::NOW - 2000 * self::DAY];

        $this->purger()->purge();

        self::assertCount(1, $this->logger->records);
        self::assertSame(['records' => 2, 'snapshots' => 0], $this->logger->records[0]['context']);
    }

    private function purger(): RecordPurger
    {
        return new RecordPurger($this->rows, $this->retention, new ClockFake(self::NOW), $this->logger);
    }
}
