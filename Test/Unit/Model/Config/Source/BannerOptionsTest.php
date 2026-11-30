<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Source;

use Hryvinskyi\CookieConsent\Api\Data\BannerCorner;
use Hryvinskyi\CookieConsent\Api\Data\BannerLayout;
use Hryvinskyi\CookieConsent\Api\Data\BannerLook;
use Hryvinskyi\CookieConsent\Api\Data\BarPosition;
use Hryvinskyi\CookieConsent\Api\Data\ButtonStyle;
use Hryvinskyi\CookieConsent\Api\Data\ColourScheme;
use Hryvinskyi\CookieConsent\Api\Data\CornerShape;
use Hryvinskyi\CookieConsent\Api\Data\SettingsTrigger;
use Hryvinskyi\CookieConsent\Model\Config\Source\BannerCorners;
use Hryvinskyi\CookieConsent\Model\Config\Source\BannerLayouts;
use Hryvinskyi\CookieConsent\Model\Config\Source\BannerLooks;
use Hryvinskyi\CookieConsent\Model\Config\Source\BarPositions;
use Hryvinskyi\CookieConsent\Model\Config\Source\ButtonStyles;
use Hryvinskyi\CookieConsent\Model\Config\Source\ColourSchemes;
use Hryvinskyi\CookieConsent\Model\Config\Source\CornerShapes;
use Hryvinskyi\CookieConsent\Model\Config\Source\SettingsTriggers;
use Magento\Framework\Data\OptionSourceInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Each banner setting offers exactly the cases of its value type, in their order, stored by value, with the
 * wording the configuration page shows
 */
class BannerOptionsTest extends TestCase
{
    /**
     * @return array<string, array{OptionSourceInterface, list<string>, list<array{string, string}>}>
     */
    public static function sources(): array
    {
        return [
            'look' => [
                new BannerLooks(),
                array_column(BannerLook::cases(), 'value'),
                [['ink', 'Ink'], ['contrast', 'Contrast'], ['paper', 'Paper']],
            ],
            'layout' => [
                new BannerLayouts(),
                array_column(BannerLayout::cases(), 'value'),
                [['bar', 'Bar'], ['box', 'Corner box'], ['dialog', 'Centred dialog']],
            ],
            'bar position' => [
                new BarPositions(),
                array_column(BarPosition::cases(), 'value'),
                [['bottom', 'Bottom'], ['top', 'Top']],
            ],
            'corner' => [
                new BannerCorners(),
                array_column(BannerCorner::cases(), 'value'),
                [['end', 'End'], ['start', 'Start']],
            ],
            'colour scheme' => [
                new ColourSchemes(),
                array_column(ColourScheme::cases(), 'value'),
                [['light', 'Light'], ['dark', 'Dark'], ['auto', 'Follow the device']],
            ],
            'corners' => [
                new CornerShapes(),
                array_column(CornerShape::cases(), 'value'),
                [['square', 'Square'], ['soft', 'Soft'], ['round', 'Round']],
            ],
            'buttons' => [
                new ButtonStyles(),
                array_column(ButtonStyle::cases(), 'value'),
                [['ink', 'Black and white'], ['own', 'Your colour']],
            ],
            'trigger' => [
                new SettingsTriggers(),
                array_column(SettingsTrigger::cases(), 'value'),
                [['float', 'Floating button'], ['footer', 'Link in the footer']],
            ],
        ];
    }

    /**
     * @param OptionSourceInterface $source
     * @param list<string> $cases
     * @param list<array{string, string}> $expected
     */
    #[DataProvider('sources')]
    public function testTheOptionsAreExactlyTheCasesWithTheirLabels(
        OptionSourceInterface $source,
        array $cases,
        array $expected
    ): void {
        $options = OptionList::pairs($source);

        self::assertSame($expected, $options);
        self::assertSame($cases, array_column($options, 0));
    }
}
