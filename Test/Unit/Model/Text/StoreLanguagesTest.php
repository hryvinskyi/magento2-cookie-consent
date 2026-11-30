<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Text;

use Hryvinskyi\CookieConsent\Model\Text\StoreLanguages;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\ScopeLocalesFake;
use PHPUnit\Framework\TestCase;

/**
 * Store views are compared by the language of their locale, against the default scope's and English
 */
class StoreLanguagesTest extends TestCase
{
    public function testLanguagesAreComparedNotLocales(): void
    {
        $languages = new StoreLanguages(new ScopeLocalesFake([
            'default' => 'de_DE',
            'website:1' => 'de_DE',
            'store:3' => 'en_GB',
            'store:1' => 'de_AT',
            'store:2' => 'fr_FR',
        ]));

        self::assertSame([1 => 'de_AT', 2 => 'fr_FR', 3 => 'en_GB'], $languages->storeLocales());
        self::assertTrue($languages->speaksDefaultLanguage(1), 'de_AT speaks the language of de_DE.');
        self::assertFalse($languages->speaksDefaultLanguage(2));
        self::assertTrue($languages->speaksDefaultLanguage(0), 'The default texts speak their own language.');
        self::assertTrue($languages->speaksSourceLanguage(3));
        self::assertFalse($languages->speaksSourceLanguage(1));
        self::assertFalse($languages->speaksSourceLanguage(0));
        self::assertSame('de_DE', $languages->localeOf(0));
        self::assertSame('de_DE', $languages->localeOf(42), 'An unknown store reads the default locale.');
    }
}
