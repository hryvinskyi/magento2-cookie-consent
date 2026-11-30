<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Cron;

use Hryvinskyi\CookieConsent\Cron\PurgeRecords;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Purge\Fixture\PurgeTables;
use Magento\Cron\Model\ConfigInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The cron scheduler knows the purge job once a day in the default group, off the full hour, and the job it names
 * resolves and runs through the real container
 *
 * Every row the test writes and the run deletes is rolled back with the test's transaction.
 */
#[AppArea('crontab')]
#[DbIsolation(true)]
class PurgeRecordsTest extends TestCase
{
    private const JOB = 'hryvinskyi_cookie_consent_purge_records';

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
        self::assertSame(PurgeRecords::class, $job['instance'] ?? null);
        self::assertSame('execute', $job['method'] ?? null);
        self::assertSame('43 2 * * *', $job['schedule'] ?? null);

        $tables = $this->objectManager->get(PurgeTables::class);
        self::assertInstanceOf(PurgeTables::class, $tables);
        $old = $tables->insertRecord(64031, 2000, $tables->hash('cron'));

        $instance = $this->objectManager->create(PurgeRecords::class);
        self::assertInstanceOf(PurgeRecords::class, $instance);
        $instance->execute();

        self::assertFalse($tables->hasRecord($old));
    }
}
