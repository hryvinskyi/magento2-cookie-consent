<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Model\Rule\Hit\HostCoverage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A script rule's pattern, read up to its first `/`, covers its own host and the hosts below it on a label
 * boundary; a `*.` pattern only the hosts below
 */
class HostCoverageTest extends TestCase
{
    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function coverage(): array
    {
        return [
            'the same host' => ['example.net', 'example.net', true],
            'a host below it' => ['example.net', 'cdn.example.net', true],
            'a host two labels below it' => ['example.net', 'a.cdn.example.net', true],
            'a host that only ends with its text' => ['example.net', 'evil-example.net', false],
            'a host that ends with it without a dot' => ['example.net', 'notexample.net', false],
            'a host above it' => ['cdn.example.net', 'example.net', false],
            'a sibling host' => ['cdn.example.net', 'static.example.net', false],
            'a pattern with a path' => ['cdn.example.net/tag/x.js', 'cdn.example.net', true],
            'a pattern with a path, a host below' => ['example.net/tag/', 'cdn.example.net', true],
            'a pattern with a path, another host' => ['cdn.example.net/tag/', 'cdn.example.org', false],
            'a wildcard, a host below' => ['*.example.net', 'cdn.example.net', true],
            'a wildcard, its own rest' => ['*.example.net', 'example.net', false],
            'a wildcard with a path' => ['*.example.net/tag/', 'a.cdn.example.net', true],
            'a wildcard, a host that only ends with its text' => ['*.example.net', 'evil-example.net', false],
            'upper case in the pattern' => ['CDN.Example.net', 'cdn.example.net', true],
            'an empty host' => ['example.net', '', false],
            'an empty pattern' => ['', 'example.net', false],
            'a pattern that is only a path' => ['/x.js', 'example.net', false],
        ];
    }

    #[DataProvider('coverage')]
    public function testWhetherAPatternCoversAHost(string $pattern, string $host, bool $covered): void
    {
        self::assertSame($covered, (new HostCoverage())->covers($pattern, $host));
    }
}
