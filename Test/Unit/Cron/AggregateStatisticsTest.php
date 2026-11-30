<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Cron;

use Hryvinskyi\CookieConsent\Cron\AggregateStatistics;
use Hryvinskyi\CookieConsent\Model\Statistics\AggregatorInterface;
use PHPUnit\Framework\TestCase;

/**
 * The counting job only hands the run to the aggregator
 */
class AggregateStatisticsTest extends TestCase
{
    public function testTheJobRunsOneCount(): void
    {
        $aggregator = new class implements AggregatorInterface {
            /**
             * @var int
             */
            public int $runs = 0;

            public function aggregate(): int
            {
                $this->runs++;

                return 0;
            }
        };

        (new AggregateStatistics($aggregator))->execute();

        self::assertSame(1, $aggregator->runs);
    }
}
