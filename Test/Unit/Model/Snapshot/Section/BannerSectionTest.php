<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Snapshot\Section;

use Hryvinskyi\CookieConsent\Model\Data\BannerTexts;
use Hryvinskyi\CookieConsent\Model\Snapshot\CanonicalJson;
use Hryvinskyi\CookieConsent\Model\Snapshot\Section\BannerSection;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BannerTextsFake;
use PHPUnit\Framework\TestCase;

/**
 * The banner's section is the ten resolved texts under fixed keys and the privacy address, read for the store asked
 * about, and its canonical bytes are fixed
 */
class BannerSectionTest extends TestCase
{
    public function testTheSectionIsTheseBytes(): void
    {
        $texts = new BannerTextsFake(new BannerTexts(
            'Wir verwenden Cookies',
            "Notwendige Cookies \"halten\" den Shop am Laufen.\nMehr unter „Cookie-Einstellungen“.",
            'Alle akzeptieren',
            'Alle ablehnen',
            'Selbst auswählen',
            'Datenschutzerklärung',
            'https://shop.example/de/datenschutz',
            'Wir haben unsere Cookies aktualisiert',
            'Bitte prüfen Sie Ihre Auswahl.',
            'Ihr Browser hat uns gebeten, Sie nicht zu verfolgen.',
            'Ihre Auswahl ist gespeichert.'
        ));
        $section = new BannerSection($texts);

        $content = $section->build(7);

        self::assertSame('banner', $section->getCode());
        self::assertSame([7], $texts->stores);
        self::assertSame(
            '{"privacyUrl":"https://shop.example/de/datenschutz","texts":{'
            . '"accept":"Alle akzeptieren",'
            . '"choose":"Selbst auswählen",'
            . '"link":"Datenschutzerklärung",'
            . '"message":"Notwendige Cookies \"halten\" den Shop am Laufen.\nMehr unter „Cookie-Einstellungen“.",'
            . '"reject":"Alle ablehnen",'
            . '"renewalMessage":"Bitte prüfen Sie Ihre Auswahl.",'
            . '"renewalTitle":"Wir haben unsere Cookies aktualisiert",'
            . '"saved":"Ihre Auswahl ist gespeichert.",'
            . '"signalNotice":"Ihr Browser hat uns gebeten, Sie nicht zu verfolgen.",'
            . '"title":"Wir verwenden Cookies"}}',
            (new CanonicalJson())->encode($content)
        );
    }

    public function testWithNoPrivacyPageTheAddressIsEmpty(): void
    {
        $section = new BannerSection(
            new BannerTextsFake(new BannerTexts('T', 'M', 'A', 'R', 'C', 'L', '', 'RT', 'RM', 'S', 'D'))
        );

        self::assertSame('', $section->build(1)['privacyUrl']);
    }

    public function testWordingThatCannotBeBuiltFailsTheSection(): void
    {
        $failure = new \RuntimeException('The store cannot be entered.');
        $section = new BannerSection(
            new BannerTextsFake(new BannerTexts('T', 'M', 'A', 'R', 'C', 'L', '', 'RT', 'RM', 'S', 'D'), $failure)
        );

        $this->expectExceptionObject($failure);

        $section->build(1);
    }
}
