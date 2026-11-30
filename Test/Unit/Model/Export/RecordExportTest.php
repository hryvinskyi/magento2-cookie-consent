<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Export;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\RecordExportStatus;
use Hryvinskyi\CookieConsent\Model\Export\ExportFilters;
use Hryvinskyi\CookieConsent\Model\Export\ExportJobMapper;
use Hryvinskyi\CookieConsent\Model\Export\RecordExport;
use Hryvinskyi\CookieConsent\Model\Record\Search\RecordQuery;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\ExportFileFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\ExportFilesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\ExportJobRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\RecordCountFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\RecordExportFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\RecordQueryFactoryFake;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;

/**
 * Starting, reading, cancelling and opening a person's exports: one active export per person, counted once, and
 * every export someone else's is answered as one that does not exist
 */
class RecordExportTest extends TestCase
{
    private const NOW = 1794657600;
    private const ADMIN = 7;
    private const OTHER = 8;

    /**
     * @var ExportJobRowsFake
     */
    private ExportJobRowsFake $rows;

    /**
     * @var ExportFilesFake
     */
    private ExportFilesFake $files;

    /**
     * @var RecordCountFake
     */
    private RecordCountFake $count;

    /**
     * @var ClockFake
     */
    private ClockFake $clock;

    protected function setUp(): void
    {
        $this->rows = new ExportJobRowsFake();
        $this->files = new ExportFilesFake();
        $this->count = new RecordCountFake(120000, true);
        $this->clock = new ClockFake(self::NOW);
    }

    public function testAStartIsQueuedWithItsFiltersAndTheCappedCountTakenOnce(): void
    {
        $export = $this->export()->start(
            new RecordQuery(20, true, 100, 200, 2, 55, DecisionMethod::Custom),
            self::ADMIN
        );

        self::assertSame(RecordExportStatus::Queued, $export->getStatus());
        self::assertSame(120000, $export->getTotal());
        self::assertTrue($export->isTotalCapped());
        self::assertSame(0, $export->getDone());
        self::assertTrue($export->includesTest());
        self::assertSame('consent-records-2026-11-14.csv', $export->getFileName());
        self::assertNull($export->getExpiresAt());
        self::assertCount(1, $this->count->queries);
        $counted = $this->count->queries[0];
        self::assertSame(
            [100, 200, 2, DecisionMethod::Custom, true, null],
            [
                $counted->getFrom(),
                $counted->getTo(),
                $counted->getStoreId(),
                $counted->getMethod(),
                $counted->includesTest(),
                $counted->getBefore(),
            ],
            'The count takes the filters and never the cursor.'
        );
        $row = $this->rows->rows[$export->getExportId()];
        self::assertSame('{"from":100,"to":200,"store":2,"method":"custom","test":true}', $row['filters']);
        self::assertSame(self::ADMIN, $row['admin_user_id']);
        self::assertSame(['open', 'commit'], $this->rows->transaction);
        self::assertSame(1, $this->rows->locks, 'The active export is read again with a lock before the insert.');
    }

    public function testASecondStartWhileOneIsActiveAnswersTheSameExportWithoutCounting(): void
    {
        $first = $this->export()->start(new RecordQuery(20), self::ADMIN);
        $this->rows->rows[$first->getExportId()]['status'] = 'running';

        $second = $this->export()->start(new RecordQuery(20, true), self::ADMIN);

        self::assertSame($first->getExportId(), $second->getExportId());
        self::assertCount(1, $this->rows->rows);
        self::assertCount(1, $this->count->queries);
    }

    public function testAnotherPersonStartsAnExportOfTheirOwn(): void
    {
        $first = $this->export()->start(new RecordQuery(20), self::ADMIN);

        $other = $this->export()->start(new RecordQuery(20), self::OTHER);

        self::assertNotSame($first->getExportId(), $other->getExportId());
    }

    public function testAFinishedExportDoesNotBlockANewOne(): void
    {
        $this->rows->seed(['status' => 'ready', 'admin_user_id' => self::ADMIN]);

        $export = $this->export()->start(new RecordQuery(20), self::ADMIN);

        self::assertSame(2, $export->getExportId());
    }

    public function testSomeoneElsesExportDoesNotExist(): void
    {
        $id = $this->rows->seed(['admin_user_id' => self::OTHER]);

        $this->expectException(NoSuchEntityException::class);

        $this->export()->get($id, self::ADMIN);
    }

    public function testTheLatestExportIsShownUnlessCancelledOrExpired(): void
    {
        self::assertNull($this->latestId());

        $failed = $this->rows->seed(['status' => 'failed']);
        self::assertSame($failed, $this->latestId());

        $this->rows->seed(['status' => 'cancelled']);
        self::assertNull($this->latestId());

        $ready = $this->rows->seed(['status' => 'ready', 'ready_at' => self::NOW, 'expires_at' => self::NOW + 1]);
        self::assertSame($ready, $this->latestId());

        $this->rows->rows[$ready]['expires_at'] = self::NOW;
        self::assertNull($this->latestId());
    }

    public function testACancelStopsAnActiveExportAndDeletesItsFile(): void
    {
        $file = $this->files->create();
        $id = $this->rows->seed(['status' => 'running', 'file' => $file]);

        $this->export()->cancel($id, self::ADMIN);

        self::assertSame('cancelled', $this->rows->rows[$id]['status']);
        self::assertSame([], $this->files->files);
    }

    public function testACancelLeavesAReadyExportAsItIs(): void
    {
        $file = $this->files->create();
        $id = $this->rows->seed(['status' => 'ready', 'file' => $file, 'expires_at' => self::NOW + 10]);

        $this->export()->cancel($id, self::ADMIN);

        self::assertSame('ready', $this->rows->rows[$id]['status']);
        self::assertArrayHasKey($file, $this->files->files);
    }

    public function testNobodyCancelsSomeoneElsesExport(): void
    {
        $id = $this->rows->seed(['status' => 'queued', 'admin_user_id' => self::OTHER]);

        try {
            $this->export()->cancel($id, self::ADMIN);
            self::fail('Someone else\'s export was cancelled.');
        } catch (NoSuchEntityException) {
            self::assertSame('queued', $this->rows->rows[$id]['status']);
        }
    }

    public function testAReadyExportOpensWithItsPathAndName(): void
    {
        $file = $this->files->create();
        $id = $this->rows->seed(['status' => 'ready', 'file' => $file, 'expires_at' => self::NOW + 10]);

        $opened = $this->export()->open($id, self::ADMIN);

        self::assertSame($this->files->path($file), $opened->getPath());
        self::assertSame('consent-records-2026-11-14.csv', $opened->getFileName());
    }

    /**
     * @return array<string, array{array<string, int|string|null>, int}>
     */
    public static function unopenable(): array
    {
        return [
            'someone else\'s' => [['admin_user_id' => self::OTHER], self::ADMIN],
            'still running' => [['status' => 'running'], self::ADMIN],
            'cancelled' => [['status' => 'cancelled'], self::ADMIN],
            'expired' => [['expires_at' => self::NOW], self::ADMIN],
        ];
    }

    /**
     * @param array<string, int|string|null> $row
     * @param int $adminUserId
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('unopenable')]
    public function testAnExportThatIsNotOfferedDoesNotOpen(array $row, int $adminUserId): void
    {
        $id = $this->rows->seed($row + [
            'status' => 'ready',
            'file' => $this->files->create(),
            'expires_at' => self::NOW + 10,
        ]);

        $this->expectException(NoSuchEntityException::class);

        $this->export()->open($id, $adminUserId);
    }

    public function testAReadyExportWhoseFileIsGoneDoesNotOpen(): void
    {
        $id = $this->rows->seed([
            'status' => 'ready',
            'file' => sprintf('%032x.csv', 42),
            'expires_at' => self::NOW + 9,
        ]);

        $this->expectException(NoSuchEntityException::class);

        $this->export()->open($id, self::ADMIN);
    }

    /**
     * The id of the export the person's page would show now
     *
     * @phpstan-impure
     * @return int|null
     */
    private function latestId(): ?int
    {
        return $this->export()->latest(self::ADMIN)?->getExportId();
    }

    private function export(): RecordExport
    {
        $filters = new ExportFilters(new RecordQueryFactoryFake());

        return new RecordExport(
            $this->rows,
            $this->files,
            $this->count,
            new RecordQueryFactoryFake(),
            $filters,
            new ExportJobMapper(new RecordExportFactoryFake(), $filters),
            new ExportFileFactoryFake(),
            $this->clock
        );
    }
}
