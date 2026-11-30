<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Console;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Console\Command\AdviseCommand;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\SuggestionTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\TestScopedAdvising;
use Magento\Framework\Console\CommandListInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The console application lists the advising command, and the command, built by the container, runs one advising
 * and prints the report
 *
 * The run may close or declare what it decides on, so the command that runs is given a run that sees only the
 * test's observations; the sandbox's own are never looked at. The run refuses to start inside a transaction, so the
 * test runs without the isolating one and removes the observation it stored; that observation's suggestion rows go
 * with it.
 */
#[DbIsolation(false)]
class AdviseCommandTest extends TestCase
{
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

    public function testTheCommandIsListedAndRunsTheAdvisingAndPrintsTheReport(): void
    {
        $observations = $this->objectManager->get(ObservationTableRows::class);
        $rows = $this->objectManager->get(SuggestionTableRows::class);
        self::assertInstanceOf(ObservationTableRows::class, $observations);
        self::assertInstanceOf(SuggestionTableRows::class, $rows);
        $id = $observations->insert(
            StorageKind::Cookie,
            ObservationTableRows::PREFIX . 'console_advised',
            ['evidence' => 'server', 'days_seen' => 1000000]
        );
        $this->inserted[] = $id;

        self::assertInstanceOf(AdviseCommand::class, $this->command());
        $scoped = $this->objectManager->get(TestScopedAdvising::class);
        self::assertInstanceOf(TestScopedAdvising::class, $scoped);
        $command = $this->objectManager->create(AdviseCommand::class, ['advising' => $scoped->create()]);
        self::assertInstanceOf(AdviseCommand::class, $command);
        $tester = new CommandTester($command);

        self::assertSame(Command::SUCCESS, $tester->execute(['--limit' => '1', '--seconds' => '30']));
        self::assertStringContainsString('Observations looked at: 1. Suggestions stored: 0.', $tester->getDisplay());
        self::assertStringContainsString('Trackers declared automatically: 0.', $tester->getDisplay());
        self::assertArrayHasKey('catalog', $rows->rows($id));
    }

    public function testAnOptionOutsideItsBoundsFails(): void
    {
        $tester = new CommandTester($this->command());

        self::assertSame(Command::FAILURE, $tester->execute(['--limit' => '0']));
    }

    private function command(): Command
    {
        $list = $this->objectManager->get(CommandListInterface::class);
        self::assertInstanceOf(CommandListInterface::class, $list);
        foreach ($list->getCommands() as $command) {
            if ($command->getName() === 'cookie-consent:advise') {
                return $command;
            }
        }

        self::fail('The console application does not list cookie-consent:advise.');
    }
}
