<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config;

use Hryvinskyi\ConfigurationFields\Model\Colour\HexColourFormat;
use Hryvinskyi\CookieConsent\Model\Config\BannerColours;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use PHPUnit\Framework\TestCase;

/**
 * Each own colour of the banner is read from its own setting at the store view's scope and handed on in the kept
 * form; a stored value that holds no colour, and a setting with nothing stored, read as empty, so the look's colour
 * stays in place
 */
class BannerColoursTest extends TestCase
{
    private const STORE = 5;

    public function testEachColourIsReadFromItsOwnSettingInTheKeptForm(): void
    {
        $config = new ScopeConfigFake([
            BannerColours::XML_PATH_BACKGROUND => ' #ABCDEF ',
            BannerColours::XML_PATH_TEXT => '#112233',
            BannerColours::XML_PATH_BUTTON_TEXT => '#A1B2C3',
        ]);
        $colours = new BannerColours($config, new HexColourFormat());

        self::assertSame(
            ['#abcdef', '#112233', '#a1b2c3'],
            [
                $colours->getBackground(self::STORE),
                $colours->getText(self::STORE),
                $colours->getButtonText(self::STORE),
            ]
        );
        self::assertSame(
            [
                [BannerColours::XML_PATH_BACKGROUND, 'store', self::STORE],
                [BannerColours::XML_PATH_TEXT, 'store', self::STORE],
                [BannerColours::XML_PATH_BUTTON_TEXT, 'store', self::STORE],
            ],
            $config->reads
        );
    }

    public function testAValueThatHoldsNoColourAndASettingWithNothingStoredReadAsEmpty(): void
    {
        $colours = new BannerColours(
            new ScopeConfigFake([BannerColours::XML_PATH_TEXT => 'red']),
            new HexColourFormat()
        );

        self::assertSame('', $colours->getText(self::STORE));
        self::assertSame('', $colours->getBackground(self::STORE));
    }
}
