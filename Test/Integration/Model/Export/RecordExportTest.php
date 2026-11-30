<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Export;

use Hryvinskyi\CookieConsent\Api\Data\RecordExportStatus;
use Hryvinskyi\CookieConsent\Api\RecordExportInterface;
use Hryvinskyi\CookieConsent\Model\Export\RecordExport;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Export\Fixture\ExportClock;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Export\Fixture\ExportFixture;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * An export from start to file through the real container, the record table, the export table and `var/`
 *
 * The records are seeded in a period of their own, long before any real record, and the export asks for that period
 * only. The export table holds no other waiting export, since every test that writes one rolls it back, so a run
 * takes the test's exports only. Every row is rolled back with the test's transaction; every export file the test
 * made is deleted when it ends.
 */
#[DbIsolation(true)]
class RecordExportTest extends TestCase
{
    /**
     * @var ExportFixture
     */
    private ExportFixture $fixture;

    protected function setUp(): void
    {
        $this->fixture = new ExportFixture(new ExportClock());
    }

    protected function tearDown(): void
    {
        $this->fixture->removeFiles();
    }

    public function testThePublishedContractResolvesToTheExportUseCase(): void
    {
        self::assertInstanceOf(
            RecordExport::class,
            Bootstrap::getObjectManager()->get(RecordExportInterface::class)
        );
    }

    public function testTheFileHoldsTheHeaderAndOneNeutralisedRowPerMatchingRecordNewestFirst(): void
    {
        $oldest = $this->fixture->record(10, 1, '=HYPERLINK("http://example.test","go")');
        $this->fixture->record(20, 2);
        $middle = $this->fixture->record(30, 1, '+1+2');
        $this->fixture->record(40, 1, 'tester', true);
        $newest = $this->fixture->record(50, 1, '@SUM(A1)');
        $exports = $this->fixture->exports();

        $started = $exports->start($this->fixture->filters(1), ExportFixture::ADMIN);
        self::assertSame(RecordExportStatus::Queued, $started->getStatus());
        self::assertSame(3, $started->getTotal());
        self::assertFalse($started->isTotalCapped());

        $this->fixture->worker(2)->run();

        $ready = $exports->get($started->getExportId(), ExportFixture::ADMIN);
        self::assertSame(RecordExportStatus::Ready, $ready->getStatus());
        self::assertSame(3, $ready->getDone());
        $readyAt = $ready->getReadyAt();
        self::assertNotNull($readyAt);
        self::assertSame($readyAt + 86400, $ready->getExpiresAt());

        $content = $this->fixture->content($started->getExportId());
        self::assertStringStartsWith("\xEF\xBB\xBF", $content);
        $lines = explode("\r\n", substr($content, 3));
        self::assertSame(
            'Recorded at (UTC),Consent ID,Replaces ID,Store view,Revision,Policy hash,Choice,Allowed categories,'
            . 'Decided at (UTC),Made in,Page,IP address,User agent',
            $lines[0]
        );
        self::assertCount(5, $lines, 'The header, three rows and the empty end after the last CRLF.');
        self::assertStringContainsString($newest, $lines[1]);
        self::assertStringEndsWith(",'@SUM(A1)", $lines[1]);
        self::assertStringContainsString($middle, $lines[2]);
        self::assertStringEndsWith(",'+1+2", $lines[2]);
        self::assertStringContainsString($oldest, $lines[3]);
        self::assertStringEndsWith(',"\'=HYPERLINK(""http://example.test"",""go"")"', $lines[3]);
        self::assertStringStartsWith(gmdate('Y-m-d\TH:i:s\Z', ExportFixture::FROM + 50) . ',', $lines[1]);
        self::assertStringContainsString(',default,', $lines[1]);
        self::assertSame('', $lines[4]);

        $file = $exports->open($started->getExportId(), ExportFixture::ADMIN);
        self::assertSame($content, file_get_contents($file->getPath()));
        self::assertSame(
            sprintf('consent-records-%s.csv', gmdate('Y-m-d', $started->getCreatedAt())),
            $file->getFileName()
        );
        self::assertStringContainsString('/var/hryvinskyi_cookie_consent/exports/', $file->getPath());
        self::assertStringNotContainsString('/pub/', $file->getPath());
    }

    public function testTestModeRecordsAreExportedOnlyWhenAskedForAndThenMarked(): void
    {
        $this->fixture->record(10);
        $test = $this->fixture->record(20, 1, 'tester', true);
        $exports = $this->fixture->exports();

        $started = $exports->start($this->fixture->filters(null, true), ExportFixture::ADMIN);
        $this->fixture->worker()->run();

        self::assertTrue($exports->get($started->getExportId(), ExportFixture::ADMIN)->includesTest());
        $lines = explode("\r\n", substr($this->fixture->content($started->getExportId()), 3));
        self::assertStringContainsString(',Page,Test,IP address,User agent', $lines[0]);
        self::assertStringContainsString($test, $lines[1]);
        self::assertStringContainsString(',yes,', $lines[1]);
        self::assertStringNotContainsString(',yes,', $lines[2]);
    }

    public function testASecondStartWhileTheFirstRunsReturnsTheSameExport(): void
    {
        $this->fixture->record(10);
        $exports = $this->fixture->exports();
        $first = $exports->start($this->fixture->filters(), ExportFixture::ADMIN);

        $second = $exports->start($this->fixture->filters(1, true), ExportFixture::ADMIN);
        $other = $exports->start($this->fixture->filters(), ExportFixture::OTHER_ADMIN);

        self::assertSame($first->getExportId(), $second->getExportId());
        self::assertNotSame($first->getExportId(), $other->getExportId());
        self::assertSame($first->getExportId(), $exports->latest(ExportFixture::ADMIN)?->getExportId());
    }

    public function testACancelMidWayStopsTheExportAndDeletesThePartialFile(): void
    {
        for ($second = 1; $second <= 6; ++$second) {
            $this->fixture->record($second);
        }
        // Every clock read moves five seconds on: the run reaches its 45 seconds after two batches of one.
        $fixture = new ExportFixture(new ExportClock(5));
        $exports = $fixture->exports();
        $started = $exports->start($fixture->filters(), ExportFixture::ADMIN);
        $fixture->worker(1)->run();
        $paused = $fixture->rows()->byId($started->getExportId());
        self::assertNotNull($paused);
        self::assertSame('queued', $paused['status']);
        $file = $paused['file'];
        self::assertNotNull($file);
        self::assertTrue($fixture->files()->exists($file));
        self::assertSame(2, $paused['done']);

        $exports->cancel($started->getExportId(), ExportFixture::ADMIN);

        self::assertSame(
            RecordExportStatus::Cancelled,
            $exports->get($started->getExportId(), ExportFixture::ADMIN)->getStatus()
        );
        self::assertFalse($fixture->files()->exists($file));
        self::assertNull($exports->latest(ExportFixture::ADMIN));
    }

    public function testOpenRefusesAnotherPersonACancelledExportAndAnExpiredOne(): void
    {
        $this->fixture->record(10);
        $exports = $this->fixture->exports();
        $ready = $exports->start($this->fixture->filters(), ExportFixture::ADMIN);
        $this->fixture->worker()->run();
        $cancelled = $exports->start($this->fixture->filters(), ExportFixture::ADMIN);
        $exports->cancel($cancelled->getExportId(), ExportFixture::ADMIN);

        $this->assertRefused(fn () => $exports->open($ready->getExportId(), ExportFixture::OTHER_ADMIN));
        $this->assertRefused(fn () => $exports->get($ready->getExportId(), ExportFixture::OTHER_ADMIN));
        $this->assertRefused(fn () => $exports->open($cancelled->getExportId(), ExportFixture::ADMIN));
        self::assertFileExists($exports->open($ready->getExportId(), ExportFixture::ADMIN)->getPath());

        $this->fixture->clock->jump(RecordExportInterface::LINK_LIFETIME);

        $this->assertRefused(fn () => $exports->open($ready->getExportId(), ExportFixture::ADMIN));
    }

    public function testTheCleanJobDeletesExpiredFilesAndTheirRows(): void
    {
        $this->fixture->record(10);
        $exports = $this->fixture->exports();
        $started = $exports->start($this->fixture->filters(), ExportFixture::ADMIN);
        $this->fixture->worker()->run();
        $file = $this->fixture->rows()->byId($started->getExportId())['file'] ?? null;
        self::assertNotNull($file);

        $this->fixture->cleaner()->clean();
        self::assertTrue($this->fixture->files()->exists($file), 'An offered file stays.');

        $this->fixture->clock->jump(RecordExportInterface::LINK_LIFETIME);
        $this->fixture->cleaner()->clean();

        self::assertFalse($this->fixture->files()->exists($file));
        self::assertNull($this->fixture->rows()->byId($started->getExportId()));
    }

    public function testTwoRunsStartedTogetherWriteOneFileOnce(): void
    {
        $this->fixture->record(10);
        $this->fixture->record(20);
        $exports = $this->fixture->exports();
        $started = $exports->start($this->fixture->filters(), ExportFixture::ADMIN);
        // Both runs read the export before either takes it.
        $seen = $this->fixture->rows()->byId($started->getExportId());
        self::assertNotNull($seen);

        $this->fixture->worker()->run();
        $content = $this->fixture->content($started->getExportId());
        $namesAfterFirst = $this->fixture->files()->names();

        self::assertFalse(
            $this->fixture->rows()->claim(
                $started->getExportId(),
                RecordExportStatus::Queued,
                $seen['updated_at'],
                $this->fixture->clock->now()->getTimestamp()
            ),
            'The second run\'s claim, guarded on what it read, finds the export taken.'
        );
        $this->fixture->worker()->run();

        self::assertSame($content, $this->fixture->content($started->getExportId()));
        self::assertSame($namesAfterFirst, $this->fixture->files()->names(), 'No second file.');
        self::assertSame(2, substr_count($content, "\r\n") - 1, 'Each record once.');
    }

    /**
     * @param callable(): mixed $call
     */
    private function assertRefused(callable $call): void
    {
        try {
            $call();
            self::fail('The export was handed out.');
        } catch (NoSuchEntityException $e) {
            self::assertStringContainsString('does not exist', $e->getMessage());
        }
    }
}
