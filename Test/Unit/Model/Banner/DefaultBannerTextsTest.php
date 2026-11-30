<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Banner;

use Hryvinskyi\CookieConsent\Model\Banner\DefaultBannerTexts;
use Hryvinskyi\CookieConsent\Model\Banner\StoreBannerTexts;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PhraseTranslatorFake;
use PHPUnit\Framework\TestCase;

/**
 * Every banner text's built-in wording, by option key: in the store view's language for a store view, in the asking
 * person's for the admin store, translated in one call
 */
class DefaultBannerTextsTest extends TestCase
{
    public function testAStoreViewGetsEveryTextInItsLanguageFromOneCall(): void
    {
        $translator = new PhraseTranslatorFake();

        $texts = (new DefaultBannerTexts($translator))->forStore(5);

        self::assertSame([
            'textTitle', 'textMessage', 'textAccept', 'textReject', 'textChoose', 'textLink', 'textRenewalTitle',
            'textRenewalMessage', 'textSignalNotice', 'textSaved',
        ], array_keys($texts));
        self::assertSame('5:We use cookies', $texts['textTitle']);
        self::assertSame('5:' . StoreBannerTexts::PHRASES[StoreBannerTexts::XML_PATH_SAVED], $texts['textSaved']);
        self::assertSame([[5, array_values(StoreBannerTexts::PHRASES)]], $translator->calls);
    }

    public function testTheAdminStoreGetsTheAskingPersonsLanguage(): void
    {
        $translator = new PhraseTranslatorFake();

        $texts = (new DefaultBannerTexts($translator))->forStore(0);

        self::assertSame('current:Reject all', $texts['textReject']);
        self::assertSame([[null, array_values(StoreBannerTexts::PHRASES)]], $translator->calls);
    }
}
