<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Source;

use Hryvinskyi\CookieConsent\Model\Config\Source\LifetimeChoices;
use Hryvinskyi\CookieConsent\Model\Config\Source\UnlistedStoredOption;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A select's stored value is added as one more option only when none of the options holds it
 */
class UnlistedStoredOptionTest extends TestCase
{
    /**
     * @return list<array{value: string, label: string}>
     */
    private static function options(): array
    {
        return [
            ['value' => '183', 'label' => '6 months'],
            ['value' => '365', 'label' => '12 months'],
        ];
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function listed(): array
    {
        return [
            'an option' => ['365'],
            'an option with whitespace' => [' 365 '],
            'an option as an integer' => [183],
            'empty' => [''],
            'nothing' => [null],
            'an array' => [['180']],
        ];
    }

    #[DataProvider('listed')]
    public function testAListedOrEmptyValueLeavesTheOptionsAsTheyAre(mixed $stored): void
    {
        self::assertSame(
            self::options(),
            (new UnlistedStoredOption())->keep(self::options(), $stored, new LifetimeChoices())
        );
    }

    public function testAnUnlistedValueIsAddedAsItIsStoredAndWordedBySource(): void
    {
        $options = (new UnlistedStoredOption())->keep(self::options(), '180', new LifetimeChoices());

        self::assertCount(3, $options);
        self::assertSame(self::options(), array_slice($options, 0, 2));
        $extra = $options[2];
        self::assertIsArray($extra);
        self::assertSame('180', $extra['value'] ?? null);
        $label = $extra['label'] ?? null;
        self::assertInstanceOf(\Stringable::class, $label);
        self::assertSame('180 days — set outside this page', (string) $label);
    }

    public function testZeroIsAValueAndIsKept(): void
    {
        $options = (new UnlistedStoredOption())->keep(self::options(), '0', new LifetimeChoices());

        self::assertCount(3, $options);
    }
}
