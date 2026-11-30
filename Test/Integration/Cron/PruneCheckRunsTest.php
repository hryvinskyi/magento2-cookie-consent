<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Cron;

use Hryvinskyi\CookieConsent\Cron\PruneCheckRuns;
use Hryvinskyi\CookieConsent\Model\Check\CheckRun;
use Hryvinskyi\CookieConsent\Model\Check\CheckRunFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Check\CheckRunStoreInterface;
use Magento\Cron\Model\ConfigInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The daily prune through the scheduler's configuration and the container, on the real table: runs older than 30
 * days go, except the newest finished run of the store; a recent run stays
 */
#[AppArea('crontab')]
#[DbIsolation(true)]
class PruneCheckRunsTest extends TestCase
{
    private const JOB = 'hryvinskyi_cookie_consent_prune_check_runs';
    private const DAY = 86400;

    /** @var ObjectManagerInterface */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    public function testTheSchedulerKnowsTheJobAndItKeepsTheNewestFinishedRunOfTheStore(): void
    {
        $config = $this->objectManager->get(ConfigInterface::class);
        self::assertInstanceOf(ConfigInterface::class, $config);
        $jobs = $config->getJobs()['default'] ?? null;
        self::assertIsArray($jobs);
        $job = $jobs[self::JOB] ?? null;
        self::assertIsArray($job);
        self::assertSame(PruneCheckRuns::class, $job['instance'] ?? null);
        self::assertSame('execute', $job['method'] ?? null);

        $now = time();
        $olderFinished = $this->storedRun($now - 50 * self::DAY, 'a', true);
        $newestFinished = $this->storedRun($now - 40 * self::DAY, 'b', true);
        $oldStopped = $this->storedRun($now - 35 * self::DAY, 'c', false);
        $recent = $this->storedRun($now - self::DAY, 'd', false);

        $prune = $this->objectManager->create(PruneCheckRuns::class);
        self::assertInstanceOf(PruneCheckRuns::class, $prune);
        $prune->execute();

        $runs = $this->runs();
        self::assertNull($runs->find($olderFinished));
        self::assertNull($runs->find($oldStopped));
        self::assertNotNull($runs->find($newestFinished));
        self::assertNotNull($runs->find($recent));
    }

    /**
     * Store a run of store 1 created at a moment, finished or stopped
     *
     * @param int $createdAt
     * @param string $token
     * @param bool $finished
     * @return int its id
     */
    private function storedRun(int $createdAt, string $token, bool $finished): int
    {
        $factory = $this->objectManager->get(CheckRunFactoryInterface::class);
        self::assertInstanceOf(CheckRunFactoryInterface::class, $factory);
        $run = $this->runs()->add(
            $factory->start(1, 1, hash('sha256', $token, true), 'f', 'opt_in', true, ['/'], $createdAt),
            $createdAt
        );
        $runId = (int) $run->getId();
        $this->runs()->update($runId, static function (CheckRun $run) use ($finished, $createdAt): void {
            $finished ? $run->finish([], $createdAt + 60) : $run->stop([], $createdAt + 60);
        });

        return $runId;
    }

    private function runs(): CheckRunStoreInterface
    {
        $runs = $this->objectManager->get(CheckRunStoreInterface::class);
        self::assertInstanceOf(CheckRunStoreInterface::class, $runs);

        return $runs;
    }
}
