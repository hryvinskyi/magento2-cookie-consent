<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Cron;

use Hryvinskyi\CookieConsent\Cron\AggregateStatistics;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture\StatisticsTables;
use Magento\Cron\Model\ConfigInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The cron scheduler knows the counting job every fifteen minutes in the default group, and the job it names
 * resolves and runs through the real container
 *
 * The record, the statistics rows and the watermark the run writes are rolled back with the test's transaction.
 */
#[AppArea('crontab')]
#[DbIsolation(true)]
class AggregateStatisticsTest extends TestCase
{
    private const JOB = 'hryvinskyi_cookie_consent_aggregate_statistics';
    private const STORE = 64041;

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    public function testTheSchedulerKnowsTheJobAndItRunsThroughTheContainer(): void
    {
        $config = $this->objectManager->get(ConfigInterface::class);
        self::assertInstanceOf(ConfigInterface::class, $config);
        $group = $config->getJobs()['default'] ?? null;
        self::assertIsArray($group);
        $job = $group[self::JOB] ?? null;
        self::assertIsArray($job);
        self::assertSame(AggregateStatistics::class, $job['instance'] ?? null);
        self::assertSame('execute', $job['method'] ?? null);
        self::assertSame('*/15 * * * *', $job['schedule'] ?? null);

        $tables = $this->objectManager->get(StatisticsTables::class);
        self::assertInstanceOf(StatisticsTables::class, $tables);
        $tables->setWatermark($tables->maxRecordId());
        $id = $tables->insertRecord(self::STORE, time() - 3600, 'withdraw', 'necessary');

        $instance = $this->objectManager->create(AggregateStatistics::class);
        self::assertInstanceOf(AggregateStatistics::class, $instance);
        $instance->execute();

        self::assertSame([gmdate('Y-m-d', time() - 3600) . '|withdraw' => 1], $tables->decisions(self::STORE));
        self::assertSame($id, $tables->watermark());
    }
}
