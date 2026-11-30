<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics;

use Hryvinskyi\CookieConsent\Model\ResourceModel\StatTables;
use Hryvinskyi\CookieConsent\Model\Statistics\StatisticsRowsInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture\StatisticsTables;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The decisions of a range per store view, by method, through the real container and table: summed over the range's
 * days, the days outside it left out
 *
 * The rows lie in June 2001, a month no real decision was counted in, under store ids no store uses, and are rolled
 * back with the test's transaction.
 */
#[DbIsolation(true)]
class StatTablesPerStoreTest extends TestCase
{
    private const STORE = 64021;
    private const OTHER_STORE = 64022;

    public function testTheDecisionsOfEachStoreViewAreSummedOverTheRange(): void
    {
        $tables = Bootstrap::getObjectManager()->get(StatisticsTables::class);
        self::assertInstanceOf(StatisticsTables::class, $tables);
        $tables->insertStat(StatTables::DECISION_TABLE, '2001-06-01', self::STORE, 'accept_all', 5);
        $tables->insertStat(StatTables::DECISION_TABLE, '2001-06-03', self::STORE, 'accept_all', 2);
        $tables->insertStat(StatTables::DECISION_TABLE, '2001-06-03', self::STORE, 'gpc', 1);
        $tables->insertStat(StatTables::DECISION_TABLE, '2001-06-02', self::OTHER_STORE, 'custom', 4);
        $tables->insertStat(StatTables::DECISION_TABLE, '2001-06-09', self::OTHER_STORE, 'custom', 100);

        $rows = Bootstrap::getObjectManager()->get(StatisticsRowsInterface::class);
        self::assertInstanceOf(StatisticsRowsInterface::class, $rows);

        self::assertSame(
            [
                ['store_id' => self::STORE, 'key' => 'accept_all', 'count' => 7],
                ['store_id' => self::STORE, 'key' => 'gpc', 'count' => 1],
                ['store_id' => self::OTHER_STORE, 'key' => 'custom', 'count' => 4],
            ],
            array_values(array_filter(
                $rows->decisionsPerStore('2001-06-01', '2001-06-07'),
                static fn (array $row): bool => in_array($row['store_id'], [self::STORE, self::OTHER_STORE], true)
            ))
        );
    }
}
