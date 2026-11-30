<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Model\Rule\Hit\StaleRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A rule is stale when it is on, was stored more than 30 days ago, held nothing back in the last 30 days, and hit
 * reports arrived in them — never on silence alone
 */
class StaleRuleTest extends TestCase
{
    private const NOW = 1794787199;
    private const DAY = 86400;

    /**
     * @return array<string, array{int, bool}>
     */
    public static function ages(): array
    {
        return [
            'stored 29 days ago' => [29 * self::DAY, false],
            'stored exactly 30 days ago' => [30 * self::DAY, false],
            'stored a second more than 30 days ago' => [30 * self::DAY + 1, true],
            'stored 31 days ago' => [31 * self::DAY, true],
        ];
    }

    #[DataProvider('ages')]
    public function testARuleMustBeStoredMoreThan30DaysAgo(int $age, bool $stale): void
    {
        self::assertSame($stale, (new StaleRule())->isStale(true, self::NOW - $age, self::NOW, 0, 12));
    }

    public function testARuleThatHeldSomethingBackIsNotStale(): void
    {
        self::assertFalse((new StaleRule())->isStale(true, self::NOW - 90 * self::DAY, self::NOW, 1, 12));
    }

    public function testARuleThatIsOffIsNotStale(): void
    {
        self::assertFalse((new StaleRule())->isStale(false, self::NOW - 90 * self::DAY, self::NOW, 0, 12));
    }

    public function testWithoutAnyReportNothingIsStale(): void
    {
        self::assertFalse((new StaleRule())->isStale(true, self::NOW - 90 * self::DAY, self::NOW, 0, 0));
    }

    public function testARuleWhoseStoringIsNotKnownIsNotStale(): void
    {
        self::assertFalse((new StaleRule())->isStale(true, null, self::NOW, 0, 12));
    }
}
