<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\TextHelp;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAction;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailability;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpOutcome;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPlace;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpTextKind;
use Hryvinskyi\CookieConsent\Model\TextHelp\AnswerSanitiser;
use Hryvinskyi\CookieConsent\Model\TextHelp\Draft;
use Hryvinskyi\CookieConsent\Model\TextHelp\TextHelp;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\TextHelp\Fake\ScriptedTextHelpProvider;
use Hryvinskyi\CookieConsent\Test\Unit\Model\TextHelp\Fake\TextHelpAvailabilityFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\TextHelp\Fake\TextHelpResultFactoryFake;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * The facade is absent without a provider, asks the first one only, passes its arguments through unchanged, cleans
 * every answer, and answers a provider's failure without throwing and without logging a text
 */
class TextHelpTest extends TestCase
{
    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->logger = new LoggerFake();
    }

    public function testWithNoProviderItIsAbsentAndAnswersNotConfigured(): void
    {
        $help = $this->help([]);

        self::assertFalse($help->isPresent());
        foreach (TextHelpPlace::cases() as $place) {
            self::assertNull($help->presentation($place));
        }
        foreach (TextHelpAction::cases() as $action) {
            self::assertSame(TextHelpAvailability::NotConfigured, $help->availability($action)->getStatus());
        }
        self::assertSame(TextHelpOutcome::NotConfigured, $help->suggest($this->draft(), 1)->getOutcome());
        self::assertSame(
            TextHelpOutcome::NotConfigured,
            $help->translate('Hello', TextHelpTextKind::BannerTitle, 0, 2)->getOutcome()
        );
        self::assertSame([], $this->logger->records);
    }

    public function testOneProviderIsAskedWithItsArgumentsUnchanged(): void
    {
        $provider = new ScriptedTextHelpProvider();
        $help = $this->help(['helper' => $provider]);
        $draft = $this->draft();

        self::assertTrue($help->isPresent());
        foreach (TextHelpPlace::cases() as $place) {
            self::assertSame('Suggest', $help->presentation($place)?->getSuggestLabel());
        }
        foreach (TextHelpAction::cases() as $action) {
            self::assertSame(TextHelpAvailability::Available, $help->availability($action)->getStatus());
        }
        $suggestion = $help->suggest($draft, 3);
        $translation = $help->translate('Hello', TextHelpTextKind::CategoryName, 0, 2);

        self::assertSame(
            [
                ['presentation', TextHelpPlace::Observed],
                ['presentation', TextHelpPlace::Declaration],
                ['presentation', TextHelpPlace::SetupTexts],
                ['availability', TextHelpAction::Suggest],
                ['availability', TextHelpAction::Translate],
                ['suggest', $draft, 3],
                ['translate', 'Hello', TextHelpTextKind::CategoryName, 0, 2],
            ],
            $provider->calls
        );
        self::assertSame(
            [TextHelpOutcome::Answered, 'A purpose.'],
            [$suggestion->getOutcome(), $suggestion->getText()]
        );
        self::assertSame('Ein Text.', $translation->getText());
        self::assertSame([], $this->logger->records);
    }

    public function testOnlyTheFirstProviderIsAsked(): void
    {
        $first = new ScriptedTextHelpProvider('First');
        $second = new ScriptedTextHelpProvider('Second');
        $help = $this->help(['first' => $first, 'second' => $second]);

        self::assertSame('First', $help->presentation(TextHelpPlace::Declaration)?->getSuggestLabel());
        $help->availability(TextHelpAction::Translate);
        $help->suggest($this->draft(), 1);
        $help->translate('Hello', TextHelpTextKind::LinkText, 1, 2);

        self::assertCount(4, $first->calls);
        self::assertSame([], $second->calls);
    }

    public function testAnItemThatIsNotAProviderIsLeftOutOnceAndLoggedWithItsName(): void
    {
        $provider = new ScriptedTextHelpProvider('Real');
        $help = $this->help(['broken' => new \stdClass(), 'real' => $provider]);

        self::assertTrue($help->isPresent());
        self::assertSame('Real', $help->presentation(TextHelpPlace::Observed)?->getSuggestLabel());

        self::assertCount(1, $this->logger->records);
        self::assertSame(LogLevel::CRITICAL, $this->logger->records[0]['level']);
        self::assertSame(['provider' => 'broken'], $this->logger->records[0]['context']);
    }

    public function testAThrowingProviderIsAnsweredWithoutThrowingAndLoggedWithoutItsTexts(): void
    {
        $provider = new ScriptedTextHelpProvider(throw: new \RuntimeException('The service is down'));
        $help = $this->help(['helper' => $provider]);

        self::assertTrue($help->isPresent());
        self::assertNull($help->presentation(TextHelpPlace::SetupTexts));
        $availability = $help->availability(TextHelpAction::Suggest);
        $suggestion = $help->suggest($this->draft(), 1);
        $translation = $help->translate('A private sentence', TextHelpTextKind::BannerMessage, 0, 1);

        self::assertSame([TextHelpAvailability::Paused, ''], [$availability->getStatus(), $availability->getReason()]);
        self::assertSame([TextHelpOutcome::Failed, ''], [$suggestion->getOutcome(), $suggestion->getText()]);
        self::assertSame(TextHelpOutcome::Failed, $translation->getOutcome());
        self::assertSame(
            ['presentation', 'availability', 'suggest', 'translate'],
            array_map(static fn (array $record): mixed => $record['context']['operation'], $this->logger->records)
        );
        foreach ($this->logger->records as $record) {
            self::assertSame(LogLevel::ERROR, $record['level']);
            self::assertSame(\RuntimeException::class, $record['context']['exception_class']);
            self::assertSame('The service is down', $record['context']['exception_message']);
            $logged = json_encode($record);
            self::assertIsString($logged);
            self::assertStringNotContainsString('_ab_session', $logged);
            self::assertStringNotContainsString('A private sentence', $logged);
        }
    }

    public function testEveryAnswerIsCleanedBeforeItIsReturned(): void
    {
        $results = new TextHelpResultFactoryFake();
        $provider = new ScriptedTextHelpProvider(
            suggestion: $results->suggested("<b>Counts</b>\x07 visits", 'essential', 'Acme', 'http://acme.test'),
            translation: $results->translated("Line one\nLine two")
        );
        $help = $this->help(['helper' => $provider]);

        $suggestion = $help->suggest($this->draft(), 1);
        $translation = $help->translate('Two lines', TextHelpTextKind::ButtonLabel, 0, 1);

        self::assertSame(
            ['Counts visits', '', 'Acme', ''],
            [
                $suggestion->getText(),
                $suggestion->getCategoryCode(),
                $suggestion->getProvider(),
                $suggestion->getProviderUrl(),
            ]
        );
        self::assertSame('Line one Line two', $translation->getText());
    }

    /**
     * @param array<array-key,mixed> $providers
     */
    private function help(array $providers): TextHelp
    {
        $results = new TextHelpResultFactoryFake();

        return new TextHelp(
            new AnswerSanitiser(
                $results,
                new CategoryRepositoryFake([CategoryFake::shipped('essential', true), CategoryFake::shipped('stats')])
            ),
            $results,
            new TextHelpAvailabilityFactoryFake(),
            $this->logger,
            $providers
        );
    }

    private function draft(): Draft
    {
        return new Draft('_ab_session', StorageKind::Cookie, '', 'cdn.example.test', 'stats', 'Keeps a session.');
    }
}
