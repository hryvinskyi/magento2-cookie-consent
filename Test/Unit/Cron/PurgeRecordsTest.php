<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Cron;

use Hryvinskyi\CookieConsent\Cron\PurgeRecords;
use Hryvinskyi\CookieConsent\Model\Record\Purge\RecordPurgerInterface;
use PHPUnit\Framework\TestCase;

/**
 * The purge job only hands the run to the purger
 */
class PurgeRecordsTest extends TestCase
{
    public function testTheJobRunsOnePurge(): void
    {
        $purger = new class implements RecordPurgerInterface {
            /**
             * @var int
             */
            public int $runs = 0;

            public function purge(): array
            {
                $this->runs++;

                return ['records' => 0, 'snapshots' => 0];
            }
        };

        (new PurgeRecords($purger))->execute();

        self::assertSame(1, $purger->runs);
    }
}
