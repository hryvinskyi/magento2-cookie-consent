<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Api\Data;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The five decision methods as the cookie spells them, and what each does with a choice
 */
class DecisionMethodTest extends TestCase
{
    #[DataProvider('methods')]
    public function testEachMethod(string $value, bool $grantsEveryCategory, bool $honoursChoice, bool $isChoice): void
    {
        $method = DecisionMethod::from($value);

        self::assertSame($grantsEveryCategory, $method->grantsEveryCategory());
        self::assertSame($honoursChoice, $method->honoursChoice());
        self::assertSame($isChoice, $method->isChoice());
    }

    /**
     * @return array<string, array{0: string, 1: bool, 2: bool, 3: bool}>
     */
    public static function methods(): array
    {
        return [
            'accept all' => ['accept_all', true, false, true],
            'reject all' => ['reject_all', false, false, true],
            'custom' => ['custom', false, true, true],
            'withdraw' => ['withdraw', false, false, false],
            'privacy signal' => ['gpc', false, false, false],
        ];
    }

    public function testThereAreExactlyFiveMethods(): void
    {
        self::assertCount(5, DecisionMethod::cases());
    }
}
