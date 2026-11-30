<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Client;

use Hryvinskyi\CookieConsent\Model\Client\UserAgentText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The user agent is cleaned and cut before it is a value: what comes out is always text a record may keep
 */
class UserAgentTextTest extends TestCase
{
    private const BROWSER = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) '
        . 'Chrome/130.0 Safari/537.36';

    public function testAnOrdinaryUserAgentIsKeptAsItIs(): void
    {
        $text = new UserAgentText();

        self::assertSame(self::BROWSER, $text->clean(self::BROWSER));
        self::assertTrue($text->isClean(self::BROWSER));
    }

    public function testAMultiByteCharacterOnThe255thByteIsLeftOutWhole(): void
    {
        $userAgent = str_repeat('a', 254) . 'é' . 'tail';

        $clean = (new UserAgentText())->clean($userAgent);

        self::assertSame(str_repeat('a', 254), $clean);
        self::assertTrue(mb_check_encoding($clean, 'UTF-8'));
    }

    public function testAFourByteCharacterAcrossTheBoundIsLeftOutWhole(): void
    {
        $userAgent = str_repeat('a', 253) . "\u{1F600}";

        self::assertSame(str_repeat('a', 253), (new UserAgentText())->clean($userAgent));
    }

    public function testAMultiByteCharacterEndingOnThe255thByteIsKept(): void
    {
        $userAgent = str_repeat('a', 253) . 'é' . 'tail';

        $clean = (new UserAgentText())->clean($userAgent);

        self::assertSame(str_repeat('a', 253) . 'é', $clean);
        self::assertSame(255, strlen($clean));
    }

    public function testALongUserAgentIsCutTo255Bytes(): void
    {
        $clean = (new UserAgentText())->clean(str_repeat(self::BROWSER, 10));

        self::assertSame(255, strlen($clean));
        self::assertStringStartsWith(self::BROWSER, $clean);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function controlCharacters(): array
    {
        return [
            'a line break' => ["Agent\r\nInjected: header", 'AgentInjected: header'],
            'a tab' => ["Agent\tName", 'AgentName'],
            'a null byte' => ["Agent\0Name", 'AgentName'],
            'escape' => ["Agent\e[31mName", 'Agent[31mName'],
            'delete' => ["Agent\x7FName", 'AgentName'],
            'a C1 control' => ["Agent\u{0085}Name", 'AgentName'],
            'surrounding spaces' => ['  Agent  ', 'Agent'],
        ];
    }

    #[DataProvider('controlCharacters')]
    public function testControlCharactersAreRemoved(string $userAgent, string $clean): void
    {
        $text = new UserAgentText();

        self::assertSame($clean, $text->clean($userAgent));
        self::assertTrue($text->isClean($clean));
    }

    public function testInvalidUtf8IsReplaced(): void
    {
        $text = new UserAgentText();

        $clean = $text->clean("Agent\xC3\x28 \xFF\xFE end");

        self::assertTrue(mb_check_encoding($clean, 'UTF-8'));
        self::assertStringStartsWith('Agent', $clean);
        self::assertStringEndsWith(' end', $clean);
        self::assertTrue($text->isClean($clean));
        self::assertFalse($text->isClean("Agent\xC3\x28"));
    }

    public function testAnEmptyUserAgentStaysEmpty(): void
    {
        $text = new UserAgentText();

        self::assertSame('', $text->clean(''));
        self::assertTrue($text->isClean(''));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function uncleanTexts(): array
    {
        return [
            '256 bytes' => [str_repeat('a', 256)],
            'a line break' => ["a\nb"],
            'a C1 control' => ["a\u{009B}b"],
            'invalid UTF-8' => ["a\xFFb"],
        ];
    }

    #[DataProvider('uncleanTexts')]
    public function testTextTheCleanerWouldChangeIsNotClean(string $userAgent): void
    {
        self::assertFalse((new UserAgentText())->isClean($userAgent));
    }
}
