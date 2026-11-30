<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics;

use Hryvinskyi\CookieConsent\Api\ConsentStatisticsInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\StatTables;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture\StatisticsTables;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The published statistics reader, resolved through the container, answers from both tables per store and summed
 *
 * The rows are written directly, on days in 2001 that no other test uses, under store ids no store uses, and are
 * rolled back with the test's transaction.
 */
#[DbIsolation(true)]
class ConsentStatisticsTest extends TestCase
{
    private const STORE = 64011;
    private const OTHER_STORE = 64012;

    /**
     * @var ConsentStatisticsInterface
     */
    private ConsentStatisticsInterface $statistics;

    protected function setUp(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $statistics = $objectManager->get(ConsentStatisticsInterface::class);
        self::assertInstanceOf(ConsentStatisticsInterface::class, $statistics);
        $this->statistics = $statistics;

        $tables = $objectManager->get(StatisticsTables::class);
        self::assertInstanceOf(StatisticsTables::class, $tables);
        $tables->insertStat(StatTables::DECISION_TABLE, '2001-03-01', self::STORE, 'accept_all', 5);
        $tables->insertStat(StatTables::DECISION_TABLE, '2001-03-01', self::STORE, 'reject_all', 2);
        $tables->insertStat(StatTables::DECISION_TABLE, '2001-03-01', self::OTHER_STORE, 'accept_all', 3);
        $tables->insertStat(StatTables::DECISION_TABLE, '2001-03-03', self::OTHER_STORE, 'custom', 1);
        $tables->insertStat(StatTables::GRANT_TABLE, '2001-03-01', self::STORE, 'necessary', 7);
        $tables->insertStat(StatTables::GRANT_TABLE, '2001-03-01', self::STORE, 'statistics', 5);
        $tables->insertStat(StatTables::GRANT_TABLE, '2001-03-01', self::OTHER_STORE, 'necessary', 3);
        $tables->insertStat(StatTables::GRANT_TABLE, '2001-03-03', self::OTHER_STORE, 'necessary', 1);
    }

    public function testOneStoreIsAnsweredOnItsOwn(): void
    {
        self::assertSame(
            ['2001-03-01' => ['accept_all' => 5, 'reject_all' => 2]],
            $this->statistics->decisionsPerDay('2001-03-01', '2001-03-31', self::STORE)
        );
        self::assertSame(
            ['2001-03-01' => ['necessary' => 7, 'statistics' => 5]],
            $this->statistics->grantsPerDay('2001-03-01', '2001-03-31', self::STORE)
        );
    }

    public function testWithoutAStoreEveryStoreIsAddedUpAndDaysWithoutDecisionsAreAbsent(): void
    {
        self::assertSame(
            [
                '2001-03-01' => ['accept_all' => 8, 'reject_all' => 2],
                '2001-03-03' => ['custom' => 1],
            ],
            $this->statistics->decisionsPerDay('2001-03-01', '2001-03-31')
        );
        self::assertSame(
            [
                '2001-03-01' => ['necessary' => 10, 'statistics' => 5],
                '2001-03-03' => ['necessary' => 1],
            ],
            $this->statistics->grantsPerDay('2001-03-01', '2001-03-31')
        );
    }

    public function testBothDaysOfTheRangeAreIncluded(): void
    {
        self::assertSame(
            ['2001-03-03' => ['custom' => 1]],
            $this->statistics->decisionsPerDay('2001-03-03', '2001-03-03', self::OTHER_STORE)
        );
    }

    public function testARangeWithoutDecisionsAnswersNothing(): void
    {
        self::assertSame([], $this->statistics->decisionsPerDay('2001-04-01', '2001-04-30'));
        self::assertSame([], $this->statistics->grantsPerDay('2001-04-01', '2001-04-30', self::STORE));
    }

    public function testARangeOverThreeHundredSixtySixDaysIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->statistics->decisionsPerDay('2001-01-01', '2002-01-03');
    }
}
