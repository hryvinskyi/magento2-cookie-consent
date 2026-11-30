<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config;

use Hryvinskyi\CookieConsent\Api\Data\GuardMode;
use Hryvinskyi\CookieConsent\Model\Config\Source\GuardModes;
use PHPUnit\Framework\TestCase;

/**
 * The guard mode setting offers each mode once, by its value, each with a label of its own
 */
class GuardSettingsModesTest extends TestCase
{
    public function testEveryModeIsOfferedOnceByItsValue(): void
    {
        $options = (new GuardModes())->toOptionArray();

        self::assertSame(
            array_map(static fn (GuardMode $mode): string => $mode->value, GuardMode::cases()),
            array_column($options, 'value')
        );
        $labels = array_map(static fn (array $option): string => (string) $option['label'], $options);
        self::assertCount(3, array_unique($labels));
        self::assertNotContains('', $labels);
    }
}
