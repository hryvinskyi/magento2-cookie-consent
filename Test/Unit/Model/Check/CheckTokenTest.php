<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check;

use Hryvinskyi\CookieConsent\Model\Check\CheckToken;
use Hryvinskyi\CookieConsent\Model\Check\RandomBytes;
use Hryvinskyi\CookieConsent\Model\Check\RandomBytesInterface;
use PHPUnit\Framework\TestCase;

/**
 * The token: 32 random bytes as base64url, recognised by its shape, kept as its SHA-256
 */
class CheckTokenTest extends TestCase
{
    public function testATokenIsThirtyTwoRandomBytesInBase64Url(): void
    {
        $random = new class implements RandomBytesInterface {
            /** @var list<int> */
            public array $asked = [];

            public function bytes(int $length): string
            {
                $this->asked[] = $length;

                return str_repeat("\xfb\xff", 16);
            }
        };
        $token = (new CheckToken($random))->issue();

        self::assertSame([32], $random->asked);
        self::assertSame(43, strlen($token));
        self::assertSame(rtrim(strtr(base64_encode(str_repeat("\xfb\xff", 16)), '+/', '-_'), '='), $token);
        self::assertTrue((new CheckToken($random))->isWellFormed($token));
    }

    public function testTextOfAnotherShapeIsNoToken(): void
    {
        $token = new CheckToken(new RandomBytes());

        self::assertFalse($token->isWellFormed(''));
        self::assertFalse($token->isWellFormed(str_repeat('a', 42)));
        self::assertFalse($token->isWellFormed(str_repeat('a', 42) . '='));
        self::assertTrue($token->isWellFormed($token->issue()));
    }

    public function testTheHashIsTheTokensSha256(): void
    {
        $token = new CheckToken(new RandomBytes());

        self::assertSame(hash('sha256', 'abc', true), $token->hash('abc'));
        self::assertSame(32, strlen($token->hash('abc')));
    }
}
