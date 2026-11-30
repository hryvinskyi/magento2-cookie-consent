<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitEntries;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A report's hits are a list of at most 20 texts `"<rule id> <address>"`; a query string or a fragment is cut off
 * the address, never refused, and one malformed entry makes the whole report malformed
 */
class HitEntriesTest extends TestCase
{
    public function testAnIdOneSpaceAndAnAddressIsAnEntry(): void
    {
        self::assertSame(
            [['rule' => 7, 'address' => 'https://cdn.example.net/tag.js']],
            (new HitEntries())->parse(['7 https://cdn.example.net/tag.js'])
        );
    }

    public function testEntriesKeepTheirOrderAndRepeats(): void
    {
        self::assertSame(
            [
                ['rule' => 3, 'address' => '//cdn.example.net/a.js'],
                ['rule' => 12, 'address' => 'https://video.example.net/embed/1'],
                ['rule' => 3, 'address' => '//cdn.example.net/a.js'],
            ],
            (new HitEntries())->parse([
                '3 //cdn.example.net/a.js',
                '12 https://video.example.net/embed/1',
                '3 //cdn.example.net/a.js',
            ])
        );
    }

    public function testAnInlineScriptLoadsNoAddress(): void
    {
        self::assertSame([['rule' => 40, 'address' => '']], (new HitEntries())->parse(['40 ']));
    }

    public function testNoHitsAreNoEntries(): void
    {
        self::assertSame([], (new HitEntries())->parse([]));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function cutOff(): array
    {
        return [
            'a query string' => ['5 https://cdn.example.net/p.gif?uid=me@example.org', 'https://cdn.example.net/p.gif'],
            'a fragment' => ['5 https://cdn.example.net/x.js#token', 'https://cdn.example.net/x.js'],
            'a query and a fragment' => ['5 https://cdn.example.net/x.js?a=1#b', 'https://cdn.example.net/x.js'],
            'a fragment, then a query' => ['5 https://cdn.example.net/x.js#a?b', 'https://cdn.example.net/x.js'],
            'nothing but a query' => ['5 ?a=1', ''],
        ];
    }

    #[DataProvider('cutOff')]
    public function testAQueryStringAndAFragmentAreCutOffNotRefused(string $hit, string $address): void
    {
        self::assertSame([['rule' => 5, 'address' => $address]], (new HitEntries())->parse([$hit]));
    }

    public function testAnAddressOfExactly512BytesIsTaken(): void
    {
        $address = 'https://cdn.example.net/' . str_repeat('a', 512 - 24);
        self::assertSame(512, strlen($address));

        self::assertSame([['rule' => 1, 'address' => $address]], (new HitEntries())->parse(['1 ' . $address]));
    }

    public function testAnAddressOf513BytesIsRefused(): void
    {
        $address = 'https://cdn.example.net/' . str_repeat('a', 513 - 24);

        self::assertNull((new HitEntries())->parse(['1 ' . $address]));
    }

    public function testTheLimitHoldsForTheAddressAsSentBeforeItsQueryIsCutOff(): void
    {
        $address = 'https://cdn.example.net/x.js?' . str_repeat('q', 500);

        self::assertNull((new HitEntries())->parse(['1 ' . $address]));
    }

    public function testMultiByteCharactersCountByTheirBytes(): void
    {
        $address = 'https://cdn.example.net/' . str_repeat("\u{e9}", 245);
        self::assertSame(514, strlen($address));

        self::assertNull((new HitEntries())->parse(['1 ' . $address]));
    }

    public function testTwentyHitsAreTakenAndTwentyOneAreRefused(): void
    {
        $twenty = array_fill(0, 20, '1 https://cdn.example.net/x.js');

        self::assertCount(20, (new HitEntries())->parse($twenty) ?? []);
        self::assertNull((new HitEntries())->parse([...$twenty, '2 https://cdn.example.net/y.js']));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function junk(): array
    {
        return [
            'no space' => ['7'],
            'no id' => [' https://cdn.example.net/x.js'],
            'an empty text' => [''],
            'a word for an id' => ['seven https://cdn.example.net/x.js'],
            'a zero id' => ['0 https://cdn.example.net/x.js'],
            'a leading zero' => ['07 https://cdn.example.net/x.js'],
            'a negative id' => ['-7 https://cdn.example.net/x.js'],
            'a signed id' => ['+7 https://cdn.example.net/x.js'],
            'a fraction' => ['7.5 https://cdn.example.net/x.js'],
            'an id past an unsigned 32-bit column' => ['4294967296 https://cdn.example.net/x.js'],
            'an id of eleven digits' => ['12345678901 https://cdn.example.net/x.js'],
            'two spaces' => ['7  https://cdn.example.net/x.js'],
            'a space inside the address' => ['7 https://cdn.example.net/a b.js'],
            'a tab for the space' => ["7\thttps://cdn.example.net/x.js"],
            'a line feed in the address' => ["7 https://cdn.example.net/x.js\n"],
            'a control character' => ["7 https://cdn.example.net/\u{7f}.js"],
            'invalid UTF-8' => ["7 https://cdn.example.net/\xC3(.js"],
            'a number' => [7],
            'a list' => [['7 https://cdn.example.net/x.js']],
            'nothing' => [null],
        ];
    }

    #[DataProvider('junk')]
    public function testJunkMakesTheReportMalformed(mixed $hit): void
    {
        self::assertNull((new HitEntries())->parse(['1 https://cdn.example.net/ok.js', $hit]));
    }

    public function testTheLargestUnsigned32BitIdIsTaken(): void
    {
        self::assertSame([['rule' => 4294967295, 'address' => '']], (new HitEntries())->parse(['4294967295 ']));
    }

    public function testHitsKeyedByAnythingButTheirPositionAreRefused(): void
    {
        self::assertNull((new HitEntries())->parse(['first' => '1 https://cdn.example.net/x.js']));
        self::assertNull((new HitEntries())->parse([1 => '1 https://cdn.example.net/x.js']));
    }
}
