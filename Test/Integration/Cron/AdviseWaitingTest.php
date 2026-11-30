<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Cron;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Cron\AdviseWaiting;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\SuggestionTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\TestScopedAdvising;
use Magento\Cron\Model\ConfigInterface;
use Magento\Cron\Model\Groups\Config\Data as CronGroups;
use Magento\Framework\App\State;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The cron scheduler knows the advising group and its job every 15 minutes, and the job runs through the real
 * container in the cron area
 *
 * The test framework loads the cron area's configuration without setting its code, so the test sets it, as the
 * platform's cron entry point does. The run may close or declare what it decides on, so the job is given a run that
 * sees only the test's observations; the sandbox's own are never looked at. The run refuses to start inside a
 * transaction, so the test runs without the isolating one and removes the observation it stored; that
 * observation's suggestion rows go with it.
 */
#[DbIsolation(false)]
class AdviseWaitingTest extends TestCase
{
    private const GROUP = 'hryvinskyi_cookie_consent_advising';

    private const JOB = 'hryvinskyi_cookie_consent_advise_waiting';

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var list<int>
     */
    private array $inserted = [];

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    protected function tearDown(): void
    {
        $rows = $this->objectManager->get(SuggestionTableRows::class);
        self::assertInstanceOf(SuggestionTableRows::class, $rows);
        $inserted = $this->inserted;
        $this->inserted = [];
        SuggestionTableRows::inEveryCase([fn () => $rows->removeObservations($inserted)]);
    }

    public function testTheSchedulerKnowsTheGroupAndTheJob(): void
    {
        $config = $this->objectManager->get(ConfigInterface::class);
        self::assertInstanceOf(ConfigInterface::class, $config);
        $jobs = $config->getJobs()[self::GROUP] ?? null;
        self::assertIsArray($jobs);
        $job = $jobs[self::JOB] ?? null;
        self::assertIsArray($job);
        self::assertSame(AdviseWaiting::class, $job['instance'] ?? null);
        self::assertSame('execute', $job['method'] ?? null);
        self::assertSame('*/15 * * * *', $job['schedule'] ?? null);

        $groups = $this->objectManager->get(CronGroups::class);
        self::assertInstanceOf(CronGroups::class, $groups);
        $separate = $groups->getByGroupId(self::GROUP)['use_separate_process'] ?? null;
        self::assertIsArray($separate);
        self::assertSame('1', SuggestionTableRows::text($separate['value'] ?? null));
    }

    #[Config('hryvinskyi_cookie_consent/suggestions/run_limit', '1')]
    public function testTheJobRunsTheAdvisingInTheCronArea(): void
    {
        $state = $this->objectManager->get(State::class);
        self::assertInstanceOf(State::class, $state);
        $observations = $this->objectManager->get(ObservationTableRows::class);
        $rows = $this->objectManager->get(SuggestionTableRows::class);
        self::assertInstanceOf(ObservationTableRows::class, $observations);
        self::assertInstanceOf(SuggestionTableRows::class, $rows);
        $id = $observations->insert(
            StorageKind::Cookie,
            ObservationTableRows::PREFIX . 'cron_advised',
            ['evidence' => 'server', 'days_seen' => 1000000]
        );
        $this->inserted[] = $id;
        $scoped = $this->objectManager->get(TestScopedAdvising::class);
        self::assertInstanceOf(TestScopedAdvising::class, $scoped);
        $job = $this->objectManager->create(AdviseWaiting::class, ['advising' => $scoped->create()]);
        self::assertInstanceOf(AdviseWaiting::class, $job);

        $state->emulateAreaCode('crontab', fn () => $job->execute());

        self::assertArrayHasKey('catalog', $rows->rows($id));
    }
}
