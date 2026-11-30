<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Source;

use Hryvinskyi\CookieConsent\Model\Config\Source\ConsentModels;
use PHPUnit\Framework\TestCase;

/**
 * Every consent model is an option, stored by its value
 */
class ConsentModelsTest extends TestCase
{
    public function testEveryModelIsAnOptionWithItsLabel(): void
    {
        $options = array_map(
            static fn (array $option): array => [$option['value'], (string) $option['label']],
            (new ConsentModels())->toOptionArray()
        );

        self::assertSame(
            [
                ['opt_in', 'Ask before anything optional runs (opt-in)'],
                ['opt_out', 'Allow until the visitor refuses (opt-out)'],
                ['notice', 'Inform only (notice)'],
            ],
            $options
        );
    }
}
