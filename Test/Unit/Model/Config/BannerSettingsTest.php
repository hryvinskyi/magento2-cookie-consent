<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config;

use Hryvinskyi\ConfigurationFields\Model\Colour\HexColourFormat;
use Hryvinskyi\CookieConsent\Api\Data\BannerCorner;
use Hryvinskyi\CookieConsent\Api\Data\BannerLayout;
use Hryvinskyi\CookieConsent\Api\Data\BannerLook;
use Hryvinskyi\CookieConsent\Api\Data\BarPosition;
use Hryvinskyi\CookieConsent\Api\Data\ButtonStyle;
use Hryvinskyi\CookieConsent\Api\Data\ColourScheme;
use Hryvinskyi\CookieConsent\Api\Data\CornerShape;
use Hryvinskyi\CookieConsent\Api\Data\SettingsTrigger;
use Hryvinskyi\CookieConsent\Model\Config\BannerSettings;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every stored choice reads as its enum case, at the store view's scope; anything the settings form would not
 * store reads as the shipped default
 */
class BannerSettingsTest extends TestCase
{
    private const STORE = 3;

    /**
     * @param string $path
     * @param \BackedEnum $case
     */
    #[DataProvider('storedChoices')]
    public function testEveryStoredChoiceReadsAsItsCase(string $path, \BackedEnum $case): void
    {
        $config = new ScopeConfigFake([$path => (string) $case->value]);

        self::assertSame($case, $this->choice(new BannerSettings($config, new HexColourFormat()), $path));
        self::assertSame([[$path, 'store', self::STORE]], $config->reads);
    }

    /**
     * @return iterable<string, array{0: string, 1: \BackedEnum}>
     */
    public static function storedChoices(): iterable
    {
        $enums = [
            BannerSettings::XML_PATH_LOOK => BannerLook::cases(),
            BannerSettings::XML_PATH_LAYOUT => BannerLayout::cases(),
            BannerSettings::XML_PATH_BAR_POSITION => BarPosition::cases(),
            BannerSettings::XML_PATH_CORNER => BannerCorner::cases(),
            BannerSettings::XML_PATH_SCHEME => ColourScheme::cases(),
            BannerSettings::XML_PATH_CORNERS => CornerShape::cases(),
            BannerSettings::XML_PATH_BUTTONS => ButtonStyle::cases(),
            BannerSettings::XML_PATH_TRIGGER => SettingsTrigger::cases(),
        ];
        foreach ($enums as $path => $cases) {
            foreach ($cases as $case) {
                yield $path . ' = ' . $case->value => [$path, $case];
            }
        }
    }

    /**
     * @param mixed $stored
     */
    #[DataProvider('unreadableChoices')]
    public function testAChoiceThatCannotBeReadIsTheDefault(mixed $stored): void
    {
        $paths = [
            BannerSettings::XML_PATH_LOOK, BannerSettings::XML_PATH_LAYOUT, BannerSettings::XML_PATH_BAR_POSITION,
            BannerSettings::XML_PATH_CORNER, BannerSettings::XML_PATH_SCHEME, BannerSettings::XML_PATH_CORNERS,
            BannerSettings::XML_PATH_BUTTONS, BannerSettings::XML_PATH_TRIGGER,
        ];
        $settings = new BannerSettings(new ScopeConfigFake(array_fill_keys($paths, $stored)), new HexColourFormat());

        self::assertSame(BannerLook::Ink, $settings->getLook(self::STORE));
        self::assertSame(BannerLayout::Box, $settings->getLayout(self::STORE));
        self::assertSame(BarPosition::Bottom, $settings->getBarPosition(self::STORE));
        self::assertSame(BannerCorner::End, $settings->getCorner(self::STORE));
        self::assertSame(ColourScheme::Auto, $settings->getColourScheme(self::STORE));
        self::assertSame(CornerShape::Soft, $settings->getCorners(self::STORE));
        self::assertSame(ButtonStyle::Ink, $settings->getButtons(self::STORE));
        self::assertSame(SettingsTrigger::Float, $settings->getTrigger(self::STORE));
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function unreadableChoices(): array
    {
        return [
            'nothing stored' => [null],
            'empty' => [''],
            'unknown' => ['sideways'],
            'another case' => ['Ink'],
            'padded' => [' bar '],
            'a list' => [['bar']],
            'a number' => [1],
        ];
    }

    #[DataProvider('accents')]
    public function testTheAccentIsASixDigitColourInLowerCaseOrTheDefault(mixed $stored, string $expected): void
    {
        $settings = new BannerSettings(
            new ScopeConfigFake([BannerSettings::XML_PATH_ACCENT => $stored]),
            new HexColourFormat()
        );

        self::assertSame($expected, $settings->getAccent(self::STORE));
    }

    /**
     * @return array<string, array{0: mixed, 1: string}>
     */
    public static function accents(): array
    {
        return [
            'stored' => ['#1a2b3c', '#1a2b3c'],
            'upper case' => ['#1A2B3C', '#1a2b3c'],
            'padded' => [" #abcdef\n", '#abcdef'],
            'nothing stored' => [null, '#8c4a2b'],
            'shorthand' => ['#abc', '#8c4a2b'],
            'no hash' => ['1a2b3c', '#8c4a2b'],
            'a name' => ['red', '#8c4a2b'],
            'a function' => ['rgb(1,2,3)', '#8c4a2b'],
            'eight digits' => ['#1a2b3c4d', '#8c4a2b'],
            'not hexadecimal' => ['#1a2b3g', '#8c4a2b'],
            'a style breakout' => ['#1a2b3c;}', '#8c4a2b'],
        ];
    }

    #[DataProvider('stackingLevels')]
    public function testTheStackingLevelIsAWholeNumberInRangeOrTheDefault(mixed $stored, int $expected): void
    {
        $settings = new BannerSettings(
            new ScopeConfigFake([BannerSettings::XML_PATH_STACKING_LEVEL => $stored]),
            new HexColourFormat()
        );

        self::assertSame($expected, $settings->getStackingLevel(self::STORE));
    }

    /**
     * @return array<string, array{0: mixed, 1: int}>
     */
    public static function stackingLevels(): array
    {
        return [
            'stored' => ['1200', 1200],
            'zero' => ['0', 0],
            'leading zeros' => ['000950', 950],
            'the largest' => ['2147483647', 2147483647],
            'an integer' => [77, 77],
            'padded' => [' 42 ', 42],
            'nothing stored' => [null, 900],
            'empty' => ['', 900],
            'one past the largest' => ['2147483648', 900],
            'far too many digits' => ['99999999999999999999', 900],
            'negative' => ['-1', 900],
            'a negative integer' => [-5, 900],
            'signed' => ['+5', 900],
            'a fraction' => ['1.5', 900],
            'a word' => ['high', 900],
        ];
    }

    /**
     * The choice a path stands for, read for the store
     *
     * @param BannerSettings $settings
     * @param string $path
     * @return \BackedEnum
     */
    private function choice(BannerSettings $settings, string $path): \BackedEnum
    {
        $readers = [
            BannerSettings::XML_PATH_LOOK => $settings->getLook(...),
            BannerSettings::XML_PATH_LAYOUT => $settings->getLayout(...),
            BannerSettings::XML_PATH_BAR_POSITION => $settings->getBarPosition(...),
            BannerSettings::XML_PATH_CORNER => $settings->getCorner(...),
            BannerSettings::XML_PATH_SCHEME => $settings->getColourScheme(...),
            BannerSettings::XML_PATH_CORNERS => $settings->getCorners(...),
            BannerSettings::XML_PATH_BUTTONS => $settings->getButtons(...),
            BannerSettings::XML_PATH_TRIGGER => $settings->getTrigger(...),
        ];

        return $readers[$path](self::STORE);
    }
}
