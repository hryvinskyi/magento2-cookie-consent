<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Export;

use Hryvinskyi\CookieConsent\Api\Data\RecordExportStatus;
use Hryvinskyi\CookieConsent\Model\Export\ExportFileFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Export\ExportFilesInterface;
use Hryvinskyi\CookieConsent\Model\Export\ExportJobRowsInterface;
use Hryvinskyi\CookieConsent\Model\Export\FilesystemExportFiles;
use Hryvinskyi\CookieConsent\Model\Export\RecordBatchesInterface;
use Hryvinskyi\CookieConsent\Model\Export\RecordExportFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Export\SearchRecordBatches;
use Hryvinskyi\CookieConsent\Model\Export\StoreCodesInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Export;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The export's ports resolve to their adapters through the real container, the factories build through the generated
 * ones, and the table's guarded writes refuse a writer that read an older row
 *
 * Every row is rolled back with the test's transaction.
 */
#[DbIsolation(true)]
class ExportWiringTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    public function testEveryPortResolvesToItsAdapter(): void
    {
        self::assertInstanceOf(Export::class, $this->objectManager->get(ExportJobRowsInterface::class));
        self::assertInstanceOf(FilesystemExportFiles::class, $this->objectManager->get(ExportFilesInterface::class));
        self::assertInstanceOf(SearchRecordBatches::class, $this->objectManager->get(RecordBatchesInterface::class));
    }

    public function testTheFactoriesBuildThroughTheGeneratedOnes(): void
    {
        $exports = $this->objectManager->get(RecordExportFactoryInterface::class);
        self::assertInstanceOf(RecordExportFactoryInterface::class, $exports);
        $export = $exports->create(4, RecordExportStatus::Ready, 10, false, 10, true, 'x.csv', 100, 200, null);
        self::assertSame(200, $export->getReadyAt());
        self::assertNull($export->getExpiresAt());

        $files = $this->objectManager->get(ExportFileFactoryInterface::class);
        self::assertInstanceOf(ExportFileFactoryInterface::class, $files);
        self::assertSame('/tmp/a.csv', $files->create('/tmp/a.csv', 'b.csv')->getPath());
    }

    public function testAStoreViewIsWrittenAsItsCodeAndOneThatIsGoneAsItsId(): void
    {
        $codes = $this->objectManager->get(StoreCodesInterface::class);
        self::assertInstanceOf(StoreCodesInterface::class, $codes);

        self::assertSame('default', $codes->code(1));
        self::assertSame('64999', $codes->code(64999));
    }

    public function testAGuardedWriteRefusesAWriterThatReadAnOlderRow(): void
    {
        $rows = $this->objectManager->get(ExportJobRowsInterface::class);
        self::assertInstanceOf(ExportJobRowsInterface::class, $rows);
        $id = $rows->insert(990003, '{"test":false}', 3, false, 1800000000);
        $seen = $rows->byId($id);
        self::assertNotNull($seen);
        self::assertSame(1800000000, $seen['created_at']);
        self::assertSame(1800000000, $seen['updated_at']);

        self::assertTrue($rows->claim($id, RecordExportStatus::Queued, $seen['updated_at'], 1800000010));
        self::assertFalse($rows->claim($id, RecordExportStatus::Queued, $seen['updated_at'], 1800000011));
        self::assertFalse($rows->progress($id, $seen['updated_at'], 1, 99, 1800000012), 'A stale heartbeat.');
        self::assertTrue($rows->progress($id, 1800000010, 1, 99, 1800000010), 'The same second still counts.');
        $written = $rows->byId($id);
        self::assertNotNull($written);
        self::assertSame([99, 1], [$written['cursor_id'], $written['done']]);
        self::assertTrue($rows->cancel($id, 990003, 1800000020));
        self::assertFalse($rows->progress($id, 1800000010, 2, 98, 1800000021), 'A cancelled export.');
        self::assertFalse($rows->cancel($id, 990003, 1800000022), 'A cancelled export stays cancelled.');
    }

    /**
     * The table holds no other waiting export: every test that writes one rolls it back
     */
    public function testAStoppedRunIsClaimableAndARecentOneIsNot(): void
    {
        $rows = $this->objectManager->get(ExportJobRowsInterface::class);
        self::assertInstanceOf(ExportJobRowsInterface::class, $rows);
        $id = $rows->insert(990004, '{"test":false}', 0, false, 1300000000);
        self::assertTrue($rows->claim($id, RecordExportStatus::Queued, 1300000000, 1300000000));

        $claimable = static fn (int $before): array => array_column(
            array_filter([$rows->claimable($before)]),
            'export_id'
        );

        self::assertNotContains($id, $claimable(1300000000));
        self::assertContains($id, $claimable(1300000001));
    }
}
