<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Snapshot;

use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;
use Hryvinskyi\CookieConsent\Api\SnapshotReconcilerInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\PolicyChange\CleanCaches;
use Hryvinskyi\CookieConsent\Model\PolicyChange\EnsureSnapshots;
use Hryvinskyi\CookieConsent\Model\PolicyChange\PolicyChange;
use Hryvinskyi\CookieConsent\Model\Snapshot\CachedPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Snapshot\Section\PolicySection;
use Hryvinskyi\CookieConsent\Model\Snapshot\SectionPoolInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The snapshot machinery resolves from a fresh container in any order, the section pool holds the policy's section
 * in every area that reads it, and the policy change stores snapshots after it cleans the caches
 */
#[DbIsolation(true)]
class SnapshotWiringTest extends TestCase
{
    /**
     * @param list<class-string> $order
     */
    #[DataProvider('orders')]
    public function testTheyResolveFromAFreshContainerInThisOrder(array $order): void
    {
        Bootstrap::getInstance()->reinitialize();
        $objectManager = Bootstrap::getObjectManager();

        foreach ($order as $type) {
            self::assertInstanceOf($type, $objectManager->get($type));
        }
    }

    /**
     * @return array<string, array{0: list<class-string>}>
     */
    public static function orders(): array
    {
        return [
            'store, change, reader, reconciler' => [[
                PolicySnapshotStoreInterface::class,
                PolicyChangeInterface::class,
                StorefrontPolicyInterface::class,
                SnapshotReconcilerInterface::class,
            ]],
            'change, store, reconciler, reader' => [[
                PolicyChangeInterface::class,
                PolicySnapshotStoreInterface::class,
                SnapshotReconcilerInterface::class,
                StorefrontPolicyInterface::class,
            ]],
            'reader, reconciler, change, store' => [[
                StorefrontPolicyInterface::class,
                SnapshotReconcilerInterface::class,
                PolicyChangeInterface::class,
                PolicySnapshotStoreInterface::class,
            ]],
        ];
    }

    public function testTheCachedPolicyIsReadByTheSharedReader(): void
    {
        $objectManager = Bootstrap::getObjectManager();

        self::assertSame(
            $objectManager->get(StorefrontPolicyInterface::class),
            $objectManager->get(CachedPolicyInterface::class)
        );
    }

    public function testThePolicyChangeStoresSnapshotsAfterItCleansTheCaches(): void
    {
        $change = Bootstrap::getObjectManager()->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChange::class, $change);
        $steps = (new \ReflectionProperty(PolicyChange::class, 'steps'))->getValue($change);
        self::assertIsArray($steps);

        self::assertSame(['clean_caches', 'ensure_snapshots'], array_keys($steps));
        self::assertInstanceOf(CleanCaches::class, $steps['clean_caches']);
        $ensure = $steps['ensure_snapshots'];
        self::assertInstanceOf(EnsureSnapshots::class, $ensure);
        self::assertSame(EnsureSnapshots::class . '\Proxy', get_class($ensure));
    }

    #[AppArea('frontend')]
    public function testTheStorefrontSeesThePolicySection(): void
    {
        $this->assertThePolicySection();
    }

    #[AppArea('adminhtml')]
    public function testTheAdminSeesThePolicySection(): void
    {
        $this->assertThePolicySection();
    }

    #[AppArea('crontab')]
    public function testCronSeesThePolicySection(): void
    {
        $this->assertThePolicySection();
    }

    #[AppArea('webapi_rest')]
    public function testTheRestApiSeesThePolicySection(): void
    {
        $this->assertThePolicySection();
    }

    private function assertThePolicySection(): void
    {
        $pool = Bootstrap::getObjectManager()->get(SectionPoolInterface::class);
        self::assertInstanceOf(SectionPoolInterface::class, $pool);

        self::assertInstanceOf(PolicySection::class, $pool->sections()[PolicySection::CODE] ?? null);
    }
}
