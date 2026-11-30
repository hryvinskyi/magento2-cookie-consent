<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation;

use Hryvinskyi\CookieConsent\Model\Observation\NameRules;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A name is stored only when it could be declared exactly as seen; a path only when it is a pathname; an initiator
 * only when it is one host a rule could name
 */
class NameRulesTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function names(): array
    {
        return [
            'a plain cookie name' => ['_ga', true],
            'a name with the alphabet\'s punctuation' => ['AMCV_1F%40AdobeOrg', true],
            'a name with colons' => ['rc::a', true],
            'a name with dots and digits' => ['_pk_id.1.1fff', true],
            'one character' => ['x', true],
            '128 characters' => [str_repeat('a', 128), true],
            '129 characters' => [str_repeat('a', 129), false],
            'empty' => ['', false],
            'a wildcard' => ['_ga*', false],
            'only a wildcard' => ['*', false],
            'a space' => ['my name', false],
            'a semicolon' => ['a;b', false],
            'an equals sign' => ['a=b', false],
            'a comma' => ['a,b', false],
            'a control character' => ["a\nb", false],
            'a character outside ASCII' => ['café', false],
            'markup' => ['<script>', true],
        ];
    }

    #[DataProvider('names')]
    public function testANameIsDeclarableOnlyInTheAlphabetWithoutAWildcard(string $name, bool $declarable): void
    {
        self::assertSame($declarable, $this->rules()->isDeclarable($name));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function paths(): array
    {
        return [
            'the root' => ['/', '/'],
            'a page' => ['/women/tops.html', '/women/tops.html'],
            'printable punctuation' => ['/a-b_c~d/%20e!', '/a-b_c~d/%20e!'],
            'empty' => ['', ''],
            'a query' => ['/checkout?email=a@b.example', ''],
            'a fragment' => ['/page#token', ''],
            'a scheme and host' => ['https://shop.example/page', ''],
            'relative' => ['page.html', ''],
            'a space' => ['/a b', ''],
            'outside ASCII' => ['/café', ''],
            'a control character' => ["/a\tb", ''],
            '255 characters' => ['/' . str_repeat('a', 254), '/' . str_repeat('a', 254)],
            '256 characters' => ['/' . str_repeat('a', 255), ''],
        ];
    }

    #[DataProvider('paths')]
    public function testAPathIsKeptOnlyWhenItIsAPathname(string $path, string $kept): void
    {
        self::assertSame($kept, $this->rules()->path($path));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function initiators(): array
    {
        return [
            'a host' => ['cdn.example.com', 'cdn.example.com'],
            'a host in capitals is lower-cased' => ['CDN.Example.COM', 'cdn.example.com'],
            'a single label' => ['localhost', 'localhost'],
            'empty' => ['', ''],
            'a wildcard host' => ['*.example.com', ''],
            'a host with a path' => ['cdn.example.com/js/', ''],
            'an address with a scheme' => ['https://cdn.example.com/x.js', ''],
            'a host with a port' => ['cdn.example.com:8080', ''],
            'a space' => ['cdn example.com', ''],
            'an underscore' => ['cdn_1.example.com', ''],
            'longer than a host may be' => [str_repeat('a', 254), ''],
        ];
    }

    #[DataProvider('initiators')]
    public function testAnInitiatorIsKeptOnlyWhenItIsOneHost(string $initiator, string $kept): void
    {
        self::assertSame($kept, $this->rules()->initiator($initiator));
    }

    private function rules(): NameRules
    {
        return new NameRules(new TrackerPatternFactoryFake(), new RulePatternFactoryFake());
    }
}
