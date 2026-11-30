<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Console\Command;

use Hryvinskyi\CookieConsent\Api\Data\AdvisingReportInterface;
use Hryvinskyi\CookieConsent\Console\Command\AdviseCommand;
use Hryvinskyi\CookieConsent\Model\Config\SuggestionSettingsRange;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisingReport;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\RecordingAdvising;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionSettingsFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The command parses its two options, runs the advising once and prints the report
 */
class AdviseCommandTest extends TestCase
{
    /**
     * @var RecordingAdvising
     */
    private RecordingAdvising $advising;

    protected function setUp(): void
    {
        $this->advising = new RecordingAdvising(new AdvisingReport(7, 2, AdvisingReportInterface::STOPPED_TIME, 3));
    }

    public function testWithoutOptionsTheConfiguredBoundsApply(): void
    {
        $tester = $this->tester();

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertSame([['waiting', 80, 30]], $this->advising->calls);
        self::assertStringContainsString('Observations looked at: 7. Suggestions stored: 2.', $tester->getDisplay());
        self::assertStringContainsString('Trackers declared automatically: 3.', $tester->getDisplay());
        self::assertStringContainsString('Stopped when the time was up.', $tester->getDisplay());
    }

    public function testTheOptionsOverrideTheConfiguredBounds(): void
    {
        $tester = $this->tester();

        self::assertSame(Command::SUCCESS, $tester->execute(['--limit' => '5', '--seconds' => '300']));
        self::assertSame([['waiting', 5, 300]], $this->advising->calls);
    }

    public function testABusyRunIsSaidAndIsNoFailure(): void
    {
        $this->advising->report = new AdvisingReport(0, 0, AdvisingReportInterface::STOPPED_BUSY);
        $tester = $this->tester();

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('Another advising run is in progress', $tester->getDisplay());
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string}>
     */
    public static function badOptions(): array
    {
        return [
            'limit zero' => [['--limit' => '0'], '--limit'],
            'limit above' => [['--limit' => '1001'], '--limit'],
            'limit words' => [['--limit' => 'all'], '--limit'],
            'seconds below' => [['--seconds' => '4'], '--seconds'],
            'seconds fraction' => [['--seconds' => '7.5'], '--seconds'],
        ];
    }

    /**
     * @param array<string, string> $options
     */
    #[DataProvider('badOptions')]
    public function testAnOptionOutsideItsBoundsFailsAndRunsNothing(array $options, string $named): void
    {
        $tester = $this->tester();

        self::assertSame(Command::FAILURE, $tester->execute($options));
        self::assertSame([], $this->advising->calls);
        self::assertStringContainsString('The ' . $named . ' option must be a whole number', $tester->getDisplay());
    }

    public function testItIsNamedForTheModule(): void
    {
        self::assertSame('cookie-consent:advise', $this->command()->getName());
    }

    private function tester(): CommandTester
    {
        return new CommandTester($this->command());
    }

    private function command(): AdviseCommand
    {
        return new AdviseCommand($this->advising, new SuggestionSettingsFake(80, 30), new SuggestionSettingsRange());
    }
}
