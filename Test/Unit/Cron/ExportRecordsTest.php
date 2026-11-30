<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Cron;

use Hryvinskyi\CookieConsent\Cron\CleanExports;
use Hryvinskyi\CookieConsent\Cron\ExportRecords;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\RecordingWorker;
use PHPUnit\Framework\TestCase;

/**
 * The export jobs run the worker and the cleaner once each, and nothing else
 */
class ExportRecordsTest extends TestCase
{
    public function testTheExportJobRunsTheWorkerOnce(): void
    {
        $worker = new RecordingWorker();

        (new ExportRecords($worker))->execute();

        self::assertSame([1, 0], [$worker->runs, $worker->cleanings]);
    }

    public function testTheCleanJobRunsTheCleanerOnce(): void
    {
        $cleaner = new RecordingWorker();

        (new CleanExports($cleaner))->execute();

        self::assertSame([0, 1], [$cleaner->runs, $cleaner->cleanings]);
    }
}
