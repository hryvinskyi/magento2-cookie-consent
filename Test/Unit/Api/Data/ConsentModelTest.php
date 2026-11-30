<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Api\Data;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which consent models grant every category before a decision
 */
class ConsentModelTest extends TestCase
{
    #[DataProvider('models')]
    public function testOnlyOptInWithholdsBeforeADecision(string $value, bool $grants): void
    {
        self::assertSame($grants, ConsentModel::from($value)->grantsBeforeDecision());
    }

    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function models(): array
    {
        return [
            'opt in' => ['opt_in', false],
            'opt out' => ['opt_out', true],
            'notice' => ['notice', true],
        ];
    }

    public function testThereAreExactlyThreeModels(): void
    {
        self::assertCount(3, ConsentModel::cases());
    }
}
