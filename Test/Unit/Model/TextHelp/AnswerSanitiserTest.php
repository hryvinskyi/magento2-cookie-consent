<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\TextHelp;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpOutcome;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpResultInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpTextKind;
use Hryvinskyi\CookieConsent\Model\TextHelp\AnswerSanitiser;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerRules;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\TextHelp\Fake\TextHelpResultFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every answer comes out as plain text within the core's limits, with a link only to an https page and a category
 * only when text help may propose it; what cannot be used is answered as unusable
 */
class AnswerSanitiserTest extends TestCase
{
    /**
     * @var TextHelpResultFactoryFake
     */
    private TextHelpResultFactoryFake $results;

    /**
     * @var AnswerSanitiser
     */
    private AnswerSanitiser $sanitiser;

    protected function setUp(): void
    {
        $this->results = new TextHelpResultFactoryFake();
        $this->sanitiser = new AnswerSanitiser(
            $this->results,
            new CategoryRepositoryFake([
                CategoryFake::shipped('necessary', true),
                CategoryFake::shipped('statistics'),
                new CategoryFake('retired', false, false),
            ])
        );
    }

    public function testEachKindIsCutToItsLimitAndKeepsLineBreaksOnlyWhereItMay(): void
    {
        foreach (TextHelpTextKind::cases() as $kind) {
            $long = $this->sanitiser->translation(
                $this->results->translated(str_repeat('ä', $kind->maxLength() + 20)),
                $kind
            );
            $lines = $this->sanitiser->translation($this->results->translated("Line one\r\nLine two"), $kind);

            self::assertSame($kind->maxLength(), mb_strlen($long->getText(), 'UTF-8'), $kind->value);
            self::assertSame(
                $kind->allowsLineBreaks() ? "Line one\nLine two" : 'Line one Line two',
                $lines->getText(),
                $kind->value
            );
        }
    }

    public function testAPurposeAndARetentionFollowTheirKindsAndAProviderTheTrackerRules(): void
    {
        $answer = $this->sanitiser->suggestion($this->results->suggested(
            str_repeat('p', 1100) . "\nmore",
            '',
            str_repeat('v', 150),
            '',
            "One\nyear " . str_repeat('r', 150)
        ));

        self::assertSame(TextHelpTextKind::Purpose->maxLength(), mb_strlen($answer->getText()));
        self::assertSame(TrackerRules::MAX_PROVIDER_LENGTH, mb_strlen($answer->getProvider()));
        self::assertSame(TextHelpTextKind::Retention->maxLength(), mb_strlen($answer->getRetention()));
        self::assertStringStartsWith('One year ', $answer->getRetention());
    }

    public function testControlCharactersGoAndATabBecomesASpace(): void
    {
        $answer = $this->sanitiser->translation(
            $this->results->translated("A\x00B\x07C\x7F\u{0080}D\tE\x1B[0m"),
            TextHelpTextKind::BannerMessage
        );

        self::assertSame('ABCD E[0m', $answer->getText());
    }

    public function testMarkupTagsAndAngleBracketsGo(): void
    {
        $answer = $this->sanitiser->translation(
            $this->results->translated('<b>Measures</b> visits <script>x()</script> a < b > c <!-- n --> <1 year'),
            TextHelpTextKind::BannerMessage
        );

        self::assertSame('Measures visits x() a b c 1 year', $answer->getText());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function emptyTexts(): array
    {
        return [
            'empty' => [''],
            'white space' => [" \n\t "],
            'markup only' => ['<br/><p></p>'],
            'control characters only' => ["\x00\x01"],
            'not UTF-8' => ["\xC3\x28"],
        ];
    }

    #[DataProvider('emptyTexts')]
    public function testAnEmptyAnswerIsUnusable(string $text): void
    {
        self::assertSame(
            TextHelpOutcome::Unusable,
            $this->sanitiser->suggestion($this->results->suggested($text, 'statistics'))->getOutcome()
        );
        self::assertSame(
            TextHelpOutcome::Unusable,
            $this->sanitiser->translation($this->results->translated($text), TextHelpTextKind::Purpose)->getOutcome()
        );
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function categories(): array
    {
        return [
            'an active category text help may propose' => [' statistics ', 'statistics'],
            'the essential category' => ['necessary', ''],
            'an inactive category' => ['retired', ''],
            'an unknown category' => ['marketing', ''],
            'none' => ['', ''],
        ];
    }

    #[DataProvider('categories')]
    public function testACategoryIsKeptOnlyWhenTextHelpMayProposeIt(string $given, string $kept): void
    {
        $answer = $this->sanitiser->suggestion($this->results->suggested('Counts visits.', $given));

        self::assertSame([TextHelpOutcome::Answered, $kept], [$answer->getOutcome(), $answer->getCategoryCode()]);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function links(): array
    {
        return [
            'https' => ['https://acme.test/privacy?x=1', 'https://acme.test/privacy?x=1'],
            'https in capitals' => ['HTTPS://acme.test/privacy', 'HTTPS://acme.test/privacy'],
            'http' => ['http://acme.test/privacy', ''],
            'a script' => ['javascript:alert(1)', ''],
            'without a host' => ['https:///privacy', ''],
            'with a space' => ['https://acme.test/a page', ''],
            'with a quote' => ['https://acme.test/"x', ''],
            'with an angle bracket' => ['https://acme.test/<x>', ''],
            'too long' => ['https://acme.test/' . str_repeat('a', 1024), ''],
        ];
    }

    #[DataProvider('links')]
    public function testALinkIsKeptOnlyAsAnHttpsAddressAndNeverCut(string $given, string $kept): void
    {
        $answer = $this->sanitiser->suggestion($this->results->suggested('Counts visits.', '', '', $given));

        self::assertSame($kept, $answer->getProviderUrl());
    }

    public function testAnUnansweredResultKeepsItsOutcomeAndItsCleanedReasonOnly(): void
    {
        $foreign = new class implements TextHelpResultInterface {
            public function getOutcome(): TextHelpOutcome
            {
                return TextHelpOutcome::Paused;
            }

            public function getText(): string
            {
                return 'A text it should not carry';
            }

            public function getCategoryCode(): string
            {
                return 'statistics';
            }

            public function getProvider(): string
            {
                return 'Acme';
            }

            public function getProviderUrl(): string
            {
                return 'https://acme.test';
            }

            public function getRetention(): string
            {
                return '1 year';
            }

            public function getReason(): string
            {
                return "<i>Daily limit</i>\nreached " . str_repeat('x', 300);
            }
        };

        foreach ([
            $this->sanitiser->suggestion($foreign),
            $this->sanitiser->translation($foreign, TextHelpTextKind::Purpose),
        ] as $answer) {
            self::assertSame(TextHelpOutcome::Paused, $answer->getOutcome());
            self::assertSame(
                ['', '', '', '', ''],
                [
                    $answer->getText(),
                    $answer->getCategoryCode(),
                    $answer->getProvider(),
                    $answer->getProviderUrl(),
                    $answer->getRetention(),
                ]
            );
            self::assertStringStartsWith('Daily limit reached xxx', $answer->getReason());
            self::assertSame(AnswerSanitiser::MAX_REASON_LENGTH, mb_strlen($answer->getReason()));
        }
    }

    public function testATranslationKeepsItsTextAlone(): void
    {
        $answer = $this->sanitiser->translation(
            $this->results->suggested('Statistik', 'statistics', 'Acme', 'https://acme.test', '1 Jahr'),
            TextHelpTextKind::CategoryName
        );

        self::assertSame(
            [TextHelpOutcome::Answered, 'Statistik', '', '', '', ''],
            [
                $answer->getOutcome(),
                $answer->getText(),
                $answer->getCategoryCode(),
                $answer->getProvider(),
                $answer->getProviderUrl(),
                $answer->getRetention(),
            ]
        );
    }
}
