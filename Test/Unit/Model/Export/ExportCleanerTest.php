<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Export;

use Hryvinskyi\CookieConsent\Model\Export\ExportCleaner;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\ExportFilesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\ExportJobRowsFake;
use PHPUnit\Framework\TestCase;

/**
 * Expired files go with their rows, final rows a week on, files nobody names an hour on; nothing else is touched
 */
class ExportCleanerTest extends TestCase
{
    private const NOW = 1794657600;

    public function testWhatNobodyMayFetchGoesAndTheRestStays(): void
    {
        $rows = new ExportJobRowsFake();
        $files = new ExportFilesFake(self::NOW - 7200);
        $expiredFile = $files->create();
        $offeredFile = $files->create();
        $runningFile = $files->create();
        $oldOrphan = $files->create();
        $files->now = self::NOW - 60;
        $youngOrphan = $files->create();

        $expired = $rows->seed(['status' => 'ready', 'file' => $expiredFile, 'expires_at' => self::NOW]);
        $offered = $rows->seed(['status' => 'ready', 'file' => $offeredFile, 'expires_at' => self::NOW + 1]);
        $running = $rows->seed(['status' => 'running', 'file' => $runningFile, 'updated_at' => self::NOW - 30 * 86400]);
        $oldFailed = $rows->seed(['status' => 'failed', 'updated_at' => self::NOW - 7 * 86400 - 1]);
        $newCancelled = $rows->seed(['status' => 'cancelled', 'updated_at' => self::NOW - 7 * 86400]);

        (new ExportCleaner($rows, $files, new ClockFake(self::NOW)))->clean();

        self::assertSame([$offered, $running, $newCancelled], array_keys($rows->rows));
        self::assertArrayNotHasKey($expired, $rows->rows);
        self::assertArrayNotHasKey($oldFailed, $rows->rows);
        self::assertSame([$offeredFile, $runningFile, $youngOrphan], array_keys($files->files));
        self::assertContains($expiredFile, $files->deleted);
        self::assertContains($oldOrphan, $files->deleted);
    }
}
