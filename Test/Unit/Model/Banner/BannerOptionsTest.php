<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Banner;

use Hryvinskyi\ConfigurationFields\Model\Colour\HexColourFormat;
use Hryvinskyi\CookieConsent\Model\Banner\BannerOptions;
use Hryvinskyi\CookieConsent\Model\Config\BannerColours;
use Hryvinskyi\CookieConsent\Model\Config\BannerSettings;
use Hryvinskyi\CookieConsent\Model\Data\BannerTexts;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BannerTextsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use PHPUnit\Framework\TestCase;

/**
 * The options are exactly the fixed keys, in their order, each with the type the storefront reads, for the store
 * asked about; each own colour of the banner sits under its own key, empty when the store view sets none
 */
class BannerOptionsTest extends TestCase
{
    public function testTheOptionsAreTheseKeysAndValues(): void
    {
        $texts = new BannerTextsFake(new BannerTexts(
            'Title',
            'Message',
            'Accept',
            'Reject',
            'Choose',
            'Link',
            'https://shop.example/privacy',
            'Renewal title',
            'Renewal message',
            'Signal',
            'Saved'
        ));
        $config = new ScopeConfigFake([
            BannerSettings::XML_PATH_LOOK => 'paper',
            BannerSettings::XML_PATH_LAYOUT => 'bar',
            BannerSettings::XML_PATH_BAR_POSITION => 'top',
            BannerSettings::XML_PATH_CORNER => 'start',
            BannerSettings::XML_PATH_SCHEME => 'dark',
            BannerSettings::XML_PATH_CORNERS => 'round',
            BannerSettings::XML_PATH_BUTTONS => 'own',
            BannerSettings::XML_PATH_ACCENT => '#ABCDEF',
            BannerSettings::XML_PATH_TRIGGER => 'footer',
            BannerSettings::XML_PATH_STACKING_LEVEL => '1200',
            BannerColours::XML_PATH_BACKGROUND => '#231a2c',
            BannerColours::XML_PATH_TEXT => '#fafafa',
            BannerColours::XML_PATH_BUTTON_TEXT => '#151515',
        ]);
        $format = new HexColourFormat();
        $options = new BannerOptions(
            new BannerSettings($config, $format),
            $texts,
            new BannerColours($config, $format)
        );

        self::assertSame(
            [
                'look' => 'paper',
                'layout' => 'bar',
                'barPosition' => 'top',
                'corner' => 'start',
                'scheme' => 'dark',
                'corners' => 'round',
                'buttons' => 'own',
                'accent' => '#abcdef',
                'backgroundColour' => '#231a2c',
                'textColour' => '#fafafa',
                'buttonTextColour' => '#151515',
                'trigger' => 'footer',
                'zIndex' => 1200,
                'privacyUrl' => 'https://shop.example/privacy',
                'textTitle' => 'Title',
                'textMessage' => 'Message',
                'textAccept' => 'Accept',
                'textReject' => 'Reject',
                'textChoose' => 'Choose',
                'textLink' => 'Link',
                'textRenewalTitle' => 'Renewal title',
                'textRenewalMessage' => 'Renewal message',
                'textSignalNotice' => 'Signal',
                'textSaved' => 'Saved',
            ],
            $options->forStore(6)
        );
        self::assertSame([6], $texts->stores);
    }

    public function testWithNothingStoredTheLookIsTheShippedDefault(): void
    {
        $format = new HexColourFormat();
        $options = (new BannerOptions(
            new BannerSettings(new ScopeConfigFake(), $format),
            new BannerTextsFake(new BannerTexts('T', 'M', 'A', 'R', 'C', 'L', '', 'RT', 'RM', 'S', 'D')),
            new BannerColours(new ScopeConfigFake(), $format)
        ))->forStore(1);

        self::assertSame(
            [
                'look' => 'ink',
                'layout' => 'box',
                'barPosition' => 'bottom',
                'corner' => 'end',
                'scheme' => 'auto',
                'corners' => 'soft',
                'buttons' => 'ink',
                'accent' => '#8c4a2b',
                'backgroundColour' => '',
                'textColour' => '',
                'buttonTextColour' => '',
                'trigger' => 'float',
                'zIndex' => 900,
                'privacyUrl' => '',
            ],
            array_slice($options, 0, 14)
        );
    }

    public function testWordingThatCannotBeBuiltFailsTheOptions(): void
    {
        $failure = new \RuntimeException('The store cannot be entered.');
        $format = new HexColourFormat();
        $options = new BannerOptions(
            new BannerSettings(new ScopeConfigFake(), $format),
            new BannerTextsFake(new BannerTexts('T', 'M', 'A', 'R', 'C', 'L', '', 'RT', 'RM', 'S', 'D'), $failure),
            new BannerColours(new ScopeConfigFake(), $format)
        );

        $this->expectExceptionObject($failure);

        $options->forStore(1);
    }
}
