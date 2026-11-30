<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Model\Rule\Hit\RegistrableHost;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The registrable part of a host: its last two labels, or three under a country's generic second level
 */
class RegistrableHostTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function hosts(): array
    {
        return [
            'two labels' => ['example.net', 'example.net'],
            'a subdomain' => ['cdn.example.net', 'example.net'],
            'deep subdomains' => ['a.b.static.example.com', 'example.com'],
            'a country domain' => ['www.example.de', 'example.de'],
            'a country domain whose second label is not generic' => ['cdn.example.io', 'example.io'],
            'under co.uk' => ['static.example.co.uk', 'example.co.uk'],
            'itself under co.uk' => ['example.co.uk', 'example.co.uk'],
            'under com.au' => ['cdn.example.com.au', 'example.com.au'],
            'under ne.jp' => ['a.example.ne.jp', 'example.ne.jp'],
            'co.uk alone' => ['co.uk', 'co.uk'],
            'a generic second level under a long top level' => ['cdn.example.co.museum', 'co.museum'],
            'one label' => ['localhost', 'localhost'],
            'an IPv4 address' => ['192.0.2.10', '192.0.2.10'],
            'upper case' => ['CDN.Example.NET', 'example.net'],
            'a trailing dot' => ['cdn.example.net.', 'example.net'],
        ];
    }

    #[DataProvider('hosts')]
    public function testTheRegistrablePartOfAHost(string $host, string $registrable): void
    {
        self::assertSame($registrable, (new RegistrableHost())->of($host));
    }
}
