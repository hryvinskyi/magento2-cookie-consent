<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics;

use Hryvinskyi\CookieConsent\Model\Statistics\SampleWeight;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The sessions one browser report stands for: the sample's inverse, rounded, at least one
 */
class SampleWeightTest extends TestCase
{
    /**
     * @return array<string, array{float, int}>
     */
    public static function samples(): array
    {
        return [
            'one in ten' => [0.1, 10],
            'every session' => [1.0, 1],
            'one in four' => [0.25, 4],
            'a third rounds down' => [0.3, 3],
            'six in ten rounds up to two' => [0.6, 2],
            'seven in ten rounds down to one' => [0.7, 1],
            'one in a thousand' => [0.001, 1000],
            'no session reports' => [0.0, 1],
            'below nothing' => [-0.5, 1],
        ];
    }

    #[DataProvider('samples')]
    public function testAReportWeighsTheSessionsTheSampleStandsFor(float $sample, int $weight): void
    {
        self::assertSame($weight, (new SampleWeight())->weight($sample));
    }
}
