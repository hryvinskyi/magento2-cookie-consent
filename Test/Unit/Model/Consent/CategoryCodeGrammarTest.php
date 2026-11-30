<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Consent;

use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which strings are category codes
 */
class CategoryCodeGrammarTest extends TestCase
{
    #[DataProvider('codes')]
    public function testItTellsACodeFromAnythingElse(string $code, bool $valid): void
    {
        self::assertSame($valid, (new CategoryCodeGrammar())->isValid($code));
    }

    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function codes(): array
    {
        return [
            'one letter' => ['a', true],
            'a word' => ['necessary', true],
            'digits and underscores after the first letter' => ['my_shop_2', true],
            '32 characters' => [str_repeat('a', 32), true],
            '33 characters' => [str_repeat('a', 33), false],
            'empty' => ['', false],
            'a leading digit' => ['1st', false],
            'a leading underscore' => ['_ga', false],
            'upper case' => ['Marketing', false],
            'a hyphen' => ['third-party', false],
            'a dot' => ['a.b', false],
            'a space' => ['a b', false],
            'a trailing line break' => ["necessary\n", false],
            'a non-ASCII letter' => ['statistiké', false],
        ];
    }
}
