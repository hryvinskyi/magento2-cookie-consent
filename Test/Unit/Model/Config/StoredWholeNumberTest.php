<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config;

use Hryvinskyi\CookieConsent\Model\Config\StoredWholeNumber;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A whole-number setting reads as the number stored when it is one from 0 to the maximum, and as nothing otherwise;
 * at the default scope, or at a store view's when asked for one
 */
class StoredWholeNumberTest extends TestCase
{
    private const PATH = 'section/group/limit';

    /**
     * @return array<string, array{mixed, int|null}>
     */
    public static function values(): array
    {
        return [
            'nothing stored' => [null, null],
            'zero' => ['0', 0],
            'digits' => ['12', 12],
            'padded digits' => [" 12\n", 12],
            'an integer' => [30, 30],
            'the maximum' => ['1000', 1000],
            'one above the maximum' => ['1001', null],
            'an integer above the maximum' => [1001, null],
            'negative' => ['-1', null],
            'a negative integer' => [-1, null],
            'a sign' => ['+5', null],
            'a fraction' => ['2.5', null],
            'a float' => [3.0, null],
            'a word' => ['many', null],
            'empty' => ['', null],
            'only whitespace' => ['   ', null],
            'six digits with leading zeros' => ['000001', 1],
            'seven digits' => ['0000001', null],
            'a list' => [['5'], null],
            'a flag' => [true, null],
        ];
    }

    #[DataProvider('values')]
    public function testAStoredValueReadsAsTheNumberItIsOrAsNothing(mixed $stored, ?int $read): void
    {
        $numbers = new StoredWholeNumber(new ScopeConfigFake([self::PATH => $stored]));

        self::assertSame($read, $numbers->read(self::PATH, 1000));
    }

    public function testWithoutAStoreViewTheDefaultScopeIsRead(): void
    {
        $config = new ScopeConfigFake([self::PATH => '7']);

        (new StoredWholeNumber($config))->read(self::PATH, 10);

        self::assertSame([[self::PATH, 'default', null]], $config->reads);
    }

    public function testWithAStoreViewItsScopeIsRead(): void
    {
        $config = new ScopeConfigFake([self::PATH => '7']);

        (new StoredWholeNumber($config))->read(self::PATH, 10, 4);

        self::assertSame([[self::PATH, 'store', 4]], $config->reads);
    }
}
