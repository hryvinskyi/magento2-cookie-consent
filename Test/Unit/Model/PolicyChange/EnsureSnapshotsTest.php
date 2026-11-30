<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\PolicyChange;

use Hryvinskyi\CookieConsent\Model\PolicyChange\EnsureSnapshots;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicySnapshotStoreFake;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * After a change, each changed store where the module is on gets its snapshot stored; a failure stops no other store
 */
class EnsureSnapshotsTest extends TestCase
{
    public function testOnlyStoresWhereTheModuleIsOnAreEnsured(): void
    {
        $settings = new ConsentSettingsFake();
        $settings->disabledStores = [2];
        $snapshots = new PolicySnapshotStoreFake();

        (new EnsureSnapshots(new ConsentActivityFake($settings), $snapshots, new LoggerFake()))->apply([1, 2, 3]);

        self::assertSame([1, 3], $snapshots->ensured);
    }

    public function testWithTestModeOnAStoreWhereTheModuleIsOffIsEnsuredToo(): void
    {
        $settings = new ConsentSettingsFake();
        $settings->disabledStores = [2];
        $snapshots = new PolicySnapshotStoreFake();

        (new EnsureSnapshots(new ConsentActivityFake($settings, true), $snapshots, new LoggerFake()))->apply([1, 2]);

        self::assertSame([1, 2], $snapshots->ensured);
    }

    public function testAFailureIsLoggedAndTheNextStoreStillRuns(): void
    {
        $snapshots = new PolicySnapshotStoreFake([], [1]);
        $logger = new LoggerFake();

        (new EnsureSnapshots(new ConsentActivityFake(), $snapshots, $logger))->apply([1, 2]);

        self::assertSame([1, 2], $snapshots->ensured);
        self::assertCount(1, $logger->records);
        self::assertSame(LogLevel::ERROR, $logger->records[0]['level']);
        self::assertSame(1, $logger->records[0]['context']['store_id']);
    }
}
