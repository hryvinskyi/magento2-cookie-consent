<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Snapshot;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Model\Snapshot\Reconciler;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CachedPolicyFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyChangeFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicySnapshotStoreFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontStoresFake;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * Each store where the module is on gets its snapshot stored; a store whose cached policy carries another hash is
 * announced, and a run that announced anything flushes once
 */
class ReconcilerTest extends TestCase
{
    /**
     * @var ConsentSettingsFake
     */
    private ConsentSettingsFake $settings;

    /**
     * @var PolicySnapshotStoreFake
     */
    private PolicySnapshotStoreFake $snapshots;

    /**
     * @var CachedPolicyFake
     */
    private CachedPolicyFake $cached;

    /**
     * @var PolicyChangeFake
     */
    private PolicyChangeFake $policyChange;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->settings = new ConsentSettingsFake();
        $this->snapshots = new PolicySnapshotStoreFake([1 => $this->hash('1'), 2 => $this->hash('2')]);
        $this->cached = new CachedPolicyFake();
        $this->policyChange = new PolicyChangeFake();
        $this->logger = new LoggerFake();
    }

    public function testACachedPolicyWithTheFreshHashIsOnlyEnsured(): void
    {
        $this->cached->policies = [1 => $this->policy($this->hash('1')), 2 => $this->policy($this->hash('2'))];

        $this->reconciler()->reconcile();

        self::assertSame([1, 2], $this->snapshots->ensured);
        self::assertSame([], $this->policyChange->announced);
        self::assertSame(0, $this->policyChange->flushes);
    }

    public function testACachedPolicyWithAnotherHashIsAnnouncedAndTheRunFlushesOnce(): void
    {
        $this->cached->policies = [1 => $this->policy($this->hash('a')), 2 => $this->policy($this->hash('b'))];

        $this->reconciler()->reconcile();

        self::assertSame([1, 2], $this->snapshots->ensured);
        self::assertSame([[1], [2]], $this->policyChange->announced);
        self::assertSame(1, $this->policyChange->flushes);
    }

    public function testOnlyTheStaleStoreIsAnnounced(): void
    {
        $this->cached->policies = [1 => $this->policy($this->hash('1')), 2 => $this->policy($this->hash('b'))];

        $this->reconciler()->reconcile();

        self::assertSame([[2]], $this->policyChange->announced);
        self::assertSame(1, $this->policyChange->flushes);
    }

    public function testAStoreWithNothingCachedIsOnlyEnsured(): void
    {
        $this->reconciler()->reconcile();

        self::assertSame([1, 2], $this->snapshots->ensured);
        self::assertSame([], $this->policyChange->announced);
        self::assertSame(0, $this->policyChange->flushes);
    }

    public function testAStoreWhereTheModuleIsOffIsSkipped(): void
    {
        $this->settings->disabledStores = [1];
        $this->cached->policies = [1 => $this->policy($this->hash('a'))];

        $this->reconciler()->reconcile();

        self::assertSame([2], $this->snapshots->ensured);
        self::assertSame([], $this->policyChange->announced);
    }

    public function testAFailingStoreIsLoggedAndTheNextStillRuns(): void
    {
        $this->snapshots->failing = [1];
        $this->cached->policies = [2 => $this->policy($this->hash('b'))];

        $this->reconciler()->reconcile();

        self::assertSame([1, 2], $this->snapshots->ensured);
        self::assertSame([[2]], $this->policyChange->announced);
        self::assertSame(1, $this->policyChange->flushes);
        self::assertCount(1, $this->logger->records);
        self::assertSame(LogLevel::ERROR, $this->logger->records[0]['level']);
        self::assertSame(1, $this->logger->records[0]['context']['store_id']);
    }

    private function reconciler(): Reconciler
    {
        return new Reconciler(
            new StorefrontStoresFake([1, 2]),
            new ConsentActivityFake($this->settings),
            $this->snapshots,
            $this->cached,
            $this->policyChange,
            $this->logger
        );
    }

    private function hash(string $digit): string
    {
        return str_repeat($digit, 64);
    }

    private function policy(string $hash): PolicyInterface
    {
        return (new PolicyFactoryFake())->create(
            ConsentModel::OptIn,
            1,
            60,
            [(new PolicyCategoryFactoryFake())->create('necessary', true, 'Necessary', '')],
            $hash
        );
    }
}
