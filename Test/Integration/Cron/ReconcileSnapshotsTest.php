<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Cron;

use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;
use Hryvinskyi\CookieConsent\Cron\ReconcileSnapshots;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotDocumentInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Magento\Cron\Model\ConfigInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The cron scheduler knows the reconciling job every five minutes in the default group, and the job it names
 * resolves and runs through the real container
 *
 * Every snapshot row the run stores is rolled back with the test's transaction; the module's cache type is switched
 * on and emptied for the test and put back afterwards.
 */
#[AppArea('crontab')]
#[DbIsolation(true)]
class ReconcileSnapshotsTest extends TestCase
{
    private const JOB = 'hryvinskyi_cookie_consent_reconcile_snapshots';

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $cacheType;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->cacheType = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
    }

    protected function tearDown(): void
    {
        $change = $this->objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);
        $change->flush();
        $this->cacheType->restore();
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheSchedulerKnowsTheJobAndItRunsThroughTheContainer(): void
    {
        $config = $this->objectManager->get(ConfigInterface::class);
        self::assertInstanceOf(ConfigInterface::class, $config);
        $group = $config->getJobs()['default'] ?? null;
        self::assertIsArray($group);
        $job = $group[self::JOB] ?? null;
        self::assertIsArray($job);
        self::assertSame(ReconcileSnapshots::class, $job['instance'] ?? null);
        self::assertSame('execute', $job['method'] ?? null);
        self::assertSame('*/5 * * * *', $job['schedule'] ?? null);

        $instance = $this->objectManager->create(ReconcileSnapshots::class);
        self::assertInstanceOf(ReconcileSnapshots::class, $instance);
        $instance->execute();

        $storeId = $this->defaultStoreId();
        $documents = $this->objectManager->get(SnapshotDocumentInterface::class);
        self::assertInstanceOf(SnapshotDocumentInterface::class, $documents);
        $snapshots = $this->objectManager->get(PolicySnapshotStoreInterface::class);
        self::assertInstanceOf(PolicySnapshotStoreInterface::class, $snapshots);
        self::assertNotNull(
            $snapshots->find($storeId, $documents->forStore($storeId)->getHash()),
            'The run stored the snapshot of what the store asks now.'
        );
    }

    private function defaultStoreId(): int
    {
        $storeManager = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getDefaultStoreView()?->getId();
    }
}
