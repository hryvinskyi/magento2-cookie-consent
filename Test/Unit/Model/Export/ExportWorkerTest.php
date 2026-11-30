<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Export;

use Hryvinskyi\CookieConsent\Api\Data\RecordExportStatus;
use Hryvinskyi\CookieConsent\Model\Export\ExportFilters;
use Hryvinskyi\CookieConsent\Model\Export\ExportJobMapper;
use Hryvinskyi\CookieConsent\Model\Export\ExportWorker;
use Hryvinskyi\CookieConsent\Model\Export\RecordCsv;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\ExportFilesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\ExportJobRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\RecordBatchesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\RecordExportFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\RecordQueryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\StoreCodesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\Ids;
use Hryvinskyi\DocumentExport\Model\Csv\CsvCell;
use Hryvinskyi\DocumentExport\Model\Csv\CsvLine;
use Hryvinskyi\DocumentExport\Model\Csv\FormulaGuard;
use PHPUnit\Framework\TestCase;

/**
 * The background run: batches by keyset into one file, the time bound and the next run going on from the cursor,
 * cancellation between batches, a failure deleting the partial file, a stopped run started over, and two runs
 * never writing one export
 */
class ExportWorkerTest extends TestCase
{
    private const START = 1794657600;

    /**
     * @var ExportJobRowsFake
     */
    private ExportJobRowsFake $rows;

    /**
     * @var ExportFilesFake
     */
    private ExportFilesFake $files;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->rows = new ExportJobRowsFake();
        $this->files = new ExportFilesFake();
        $this->logger = new LoggerFake();
    }

    public function testTheRunWritesEveryBatchIntoOneFileAndMarksTheExportReadyForADay(): void
    {
        $id = $this->rows->seed(['updated_at' => self::START - 5]);
        $batches = new RecordBatchesFake([1, 2, 3, 4, 5]);

        $this->worker($batches, new ClockFake(self::START), 2)->run();

        $row = $this->rows->rows[$id];
        self::assertSame('ready', $row['status']);
        self::assertSame(5, $row['done']);
        self::assertSame(1, $row['cursor_id']);
        self::assertSame(self::START, $row['ready_at']);
        self::assertSame(self::START + 86400, $row['expires_at']);
        self::assertSame(
            [null, 4, 2, 1],
            array_column($batches->calls, 'before'),
            'Each batch starts below the last record written, until one finds nothing.'
        );
        self::assertSame([2, 2, 2, 2], array_column($batches->calls, 'size'));
        $file = $row['file'];
        self::assertNotNull($file);
        self::assertSame([5, 4, 3, 2, 1], $this->writtenIds($this->files->files[$file]));
        self::assertStringStartsWith("\xEF\xBB\xBFRecorded at (UTC),", $this->files->files[$file]);
        self::assertSame([], $this->logger->records);
    }

    public function testTheTimeBoundHandsTheExportBackAndTheNextRunGoesOnFromTheCursor(): void
    {
        $id = $this->rows->seed(['updated_at' => self::START - 5]);
        $batches = new RecordBatchesFake([1, 2, 3, 4, 5]);
        // Every read moves the clock five seconds on: the first run reaches its 45 seconds after two batches.
        $this->worker($batches, new ClockFake(self::START, 5), 2)->run();

        $paused = $this->rows->rows[$id];
        self::assertSame('queued', $paused['status']);
        self::assertSame(4, $paused['done']);
        self::assertSame(2, $paused['cursor_id']);
        $file = $paused['file'];
        self::assertNotNull($file);

        $this->worker($batches, new ClockFake(self::START + 60), 2)->run();

        $done = $this->rows->rows[$id];
        self::assertSame('ready', $done['status']);
        self::assertSame(5, $done['done']);
        self::assertSame($file, $done['file'], 'The next run goes on in the same file.');
        self::assertSame(2, $batches->calls[2]['before'], 'The next run starts below the stored cursor.');
        self::assertSame([5, 4, 3, 2, 1], $this->writtenIds($this->files->files[$file]), 'No record twice.');
        self::assertSame(1, substr_count($this->files->files[$file], 'Recorded at (UTC)'), 'One header.');
    }

    public function testACancellationBetweenBatchesStopsTheRunAndDeletesTheFile(): void
    {
        $id = $this->rows->seed(['updated_at' => self::START - 5]);
        $this->rows->afterProgress = function (int $exportId): void {
            $this->rows->cancel($exportId, 7, self::START);
        };
        $batches = new RecordBatchesFake([1, 2, 3, 4, 5]);

        $this->worker($batches, new ClockFake(self::START), 2)->run();

        self::assertSame('cancelled', $this->rows->rows[$id]['status']);
        self::assertCount(1, $batches->calls, 'No batch is read after the cancellation.');
        self::assertSame([], $this->files->files);
        self::assertSame(2, $this->rows->rows[$id]['done']);
    }

    public function testAFailureMarksTheExportFailedDeletesThePartialFileAndLogsNoRecordData(): void
    {
        $id = $this->rows->seed(['updated_at' => self::START - 5]);

        $this->worker(new RecordBatchesFake([1, 2, 3, 4, 5], 2), new ClockFake(self::START), 2)->run();

        self::assertSame('failed', $this->rows->rows[$id]['status']);
        self::assertSame([], $this->files->files);
        self::assertCount(1, $this->logger->records);
        $record = $this->logger->records[0];
        self::assertSame('error', $record['level']);
        self::assertSame(
            [
                'export_id' => $id,
                'exception' => \UnexpectedValueException::class,
                'reason' => 'A stored consent record names an unknown decision method.',
            ],
            $record['context']
        );
        self::assertStringNotContainsString(Ids::of(5), json_encode($record, JSON_THROW_ON_ERROR));
    }

    public function testARunThatStoppedIsStartedOverInANewFile(): void
    {
        $stale = $this->files->create();
        $this->files->append($stale, "\xEF\xBB\xBFheader\r\nhalf a ro");
        $id = $this->rows->seed([
            'status' => 'running',
            'file' => $stale,
            'cursor_id' => 3,
            'done' => 2,
            'updated_at' => self::START - 91,
        ]);

        $this->worker(new RecordBatchesFake([1, 2, 3, 4, 5]), new ClockFake(self::START), 10)->run();

        $row = $this->rows->rows[$id];
        self::assertSame('ready', $row['status']);
        self::assertNotSame($stale, $row['file']);
        self::assertContains($stale, $this->files->deleted);
        self::assertSame(5, $row['done']);
        self::assertNotNull($row['file']);
        self::assertSame([5, 4, 3, 2, 1], $this->writtenIds($this->files->files[$row['file']]));
    }

    public function testARunningExportWithARecentHeartbeatIsLeftToItsRun(): void
    {
        $id = $this->rows->seed([
            'status' => 'running',
            'file' => $this->files->create(),
            'updated_at' => self::START - 89,
        ]);
        $batches = new RecordBatchesFake([1]);

        $this->worker($batches, new ClockFake(self::START), 10)->run();

        self::assertSame('running', $this->rows->rows[$id]['status']);
        self::assertSame([], $batches->calls);
    }

    public function testOfTwoRunsThatReadTheSameExportOnlyOneTakesIt(): void
    {
        $id = $this->rows->seed(['updated_at' => self::START - 5]);
        $seen = $this->rows->rows[$id];
        $batches = new RecordBatchesFake([1, 2, 3]);

        $this->worker($batches, new ClockFake(self::START), 10)->run();
        // The second run read the row before the first one took it: its guarded claim finds the row changed.
        $second = $this->rows->claim($id, RecordExportStatus::Queued, $seen['updated_at'], self::START);

        self::assertFalse($second);
        self::assertCount(1, $this->files->files, 'One file.');
        self::assertCount(2, $batches->calls, 'Every batch read once.');
    }

    public function testARunThatLosesItsExportStopsAndDeletesItsOwnFile(): void
    {
        $id = $this->rows->seed(['updated_at' => self::START - 5]);
        // Another run takes the export over after the first batch, as if this run had stalled past the bound.
        $this->rows->afterProgress = function (int $exportId): void {
            $this->rows->takeOver($exportId, self::START + 500, sprintf('%032x.csv', 99));
        };
        $batches = new RecordBatchesFake([1, 2, 3, 4, 5]);

        $this->worker($batches, new ClockFake(self::START), 2)->run();

        self::assertSame('running', $this->rows->rows[$id]['status'], 'The export is the other run\'s now.');
        self::assertCount(1, $batches->calls);
        self::assertSame([], $this->files->files, 'The losing run deleted the file nobody names any more.');
    }

    public function testTheRunTakesTheNextWaitingExportWhileTimeIsLeft(): void
    {
        $first = $this->rows->seed(['updated_at' => self::START - 5]);
        $second = $this->rows->seed([
            'updated_at' => self::START - 5,
            'filters' => '{"from":null,"to":null,"store":null,"method":null,"test":true}',
        ]);
        $batches = new RecordBatchesFake([1, 2]);

        $this->worker($batches, new ClockFake(self::START), 10)->run();

        self::assertSame('ready', $this->rows->rows[$first]['status']);
        self::assertSame('ready', $this->rows->rows[$second]['status']);
        self::assertSame([false, false, true, true], array_column($batches->calls, 'test'));
        $file = $this->rows->rows[$second]['file'];
        self::assertNotNull($file);
        self::assertStringContainsString(',Page,Test,IP address,', $this->files->files[$file]);
    }

    public function testARunWithNothingWaitingWritesNothing(): void
    {
        $batches = new RecordBatchesFake([1]);

        $this->worker($batches, new ClockFake(self::START), 10)->run();

        self::assertSame([], $batches->calls);
        self::assertSame([], $this->files->files);
    }

    public function testAnEmptyBatchSizeIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->worker(new RecordBatchesFake([]), new ClockFake(), 0);
    }

    private function worker(RecordBatchesFake $batches, ClockFake $clock, int $batchSize): ExportWorker
    {
        $filters = new ExportFilters(new RecordQueryFactoryFake());

        return new ExportWorker(
            $this->rows,
            $this->files,
            $batches,
            $filters,
            new RecordCsv(new CsvLine(new CsvCell(new FormulaGuard())), new StoreCodesFake()),
            new ExportJobMapper(new RecordExportFactoryFake(), $filters),
            $clock,
            $this->logger,
            $batchSize
        );
    }

    /**
     * The record numbers a file holds, in its order, read from each row's consent id
     *
     * @param string $content
     * @return list<int>
     */
    private function writtenIds(string $content): array
    {
        preg_match_all('/3f2b8a5e-9c1d-4e7a-b1f0-(\d{12})/', $content, $matches);

        return array_map('intval', $matches[1]);
    }
}
