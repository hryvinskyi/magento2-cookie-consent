<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Cron;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Cron\PruneObservations;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Magento\Cron\Model\ConfigInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The cron scheduler knows the pruning job once a day in the default group, and the job it names resolves and runs
 * through the real container
 *
 * Every row the run deletes is rolled back with the test's transaction.
 */
#[AppArea('crontab')]
#[DbIsolation(true)]
class PruneObservationsTest extends TestCase
{
    private const JOB = 'hryvinskyi_cookie_consent_prune_observations';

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
        self::assertSame(PruneObservations::class, $job['instance'] ?? null);
        self::assertSame('execute', $job['method'] ?? null);
        self::assertSame('17 3 * * *', $job['schedule'] ?? null);

        $rows = $this->objectManager->get(ObservationTableRows::class);
        self::assertInstanceOf(ObservationTableRows::class, $rows);
        $name = ObservationTableRows::PREFIX . 'cron_old';
        $rows->insert(StorageKind::Cookie, $name, ['last_seen_on' => gmdate('Y-m-d', time() - 400 * 86400)]);

        $instance = $this->objectManager->create(PruneObservations::class);
        self::assertInstanceOf(PruneObservations::class, $instance);
        $instance->execute();

        self::assertNull($rows->row(StorageKind::Cookie, $name));
    }
}
