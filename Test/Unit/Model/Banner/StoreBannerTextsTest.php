<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Banner;

use Hryvinskyi\CookieConsent\Model\Banner\StoreBannerTexts;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BannerTextsFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PhraseTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PrivacyPageFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use PHPUnit\Framework\TestCase;

/**
 * A text saved for the store view wins; an empty, whitespace-only or unreadable one falls through to the built-in
 * phrase, and every phrase that fell through is translated for the store in a single call
 */
class StoreBannerTextsTest extends TestCase
{
    private const STORE = 4;

    public function testWithNothingSavedEveryTextIsItsPhraseTranslatedInOneCall(): void
    {
        $translator = new PhraseTranslatorFake();
        $texts = $this->reader(new ScopeConfigFake(), $translator)->forStore(self::STORE);

        self::assertSame([[self::STORE, array_values(StoreBannerTexts::PHRASES)]], $translator->calls);
        self::assertSame('4:We use cookies', $texts->getTitle());
        self::assertSame('4:' . StoreBannerTexts::PHRASES[StoreBannerTexts::XML_PATH_MESSAGE], $texts->getMessage());
        self::assertSame('4:Accept all', $texts->getAcceptLabel());
        self::assertSame('4:Reject all', $texts->getRejectLabel());
        self::assertSame('4:Let me choose', $texts->getChooseLabel());
        self::assertSame('4:Privacy policy', $texts->getLinkText());
        self::assertSame('4:We have updated our cookies', $texts->getRenewalTitle());
        self::assertSame(
            '4:' . StoreBannerTexts::PHRASES[StoreBannerTexts::XML_PATH_RENEWAL_MESSAGE],
            $texts->getRenewalMessage()
        );
        self::assertSame(
            '4:Your browser asked us not to track you, so only necessary cookies are in use.',
            $texts->getSignalNotice()
        );
        self::assertSame(
            '4:Your choice is saved. You can change it at any time under “Cookie settings”.',
            $texts->getSavedMessage()
        );
    }

    public function testASavedTextWinsTrimmedAndOnlyTheOthersAreTranslated(): void
    {
        $translator = new PhraseTranslatorFake();
        $config = new ScopeConfigFake([
            StoreBannerTexts::XML_PATH_TITLE => "  Cookies here \n",
            StoreBannerTexts::XML_PATH_ACCEPT => 'Fine',
            StoreBannerTexts::XML_PATH_REJECT => '',
            StoreBannerTexts::XML_PATH_CHOOSE => " \t ",
            StoreBannerTexts::XML_PATH_LINK => ['not', 'text'],
            StoreBannerTexts::XML_PATH_SAVED => "Saved.\nThanks.",
        ]);

        $texts = $this->reader($config, $translator)->forStore(self::STORE);

        self::assertSame('Cookies here', $texts->getTitle());
        self::assertSame('Fine', $texts->getAcceptLabel());
        self::assertSame("Saved.\nThanks.", $texts->getSavedMessage());
        self::assertSame('4:Reject all', $texts->getRejectLabel(), 'An empty text falls through.');
        self::assertSame('4:Let me choose', $texts->getChooseLabel(), 'A whitespace-only text falls through.');
        self::assertSame('4:Privacy policy', $texts->getLinkText(), 'A value that is not text falls through.');
        self::assertSame(
            [[
                self::STORE,
                [
                    StoreBannerTexts::PHRASES[StoreBannerTexts::XML_PATH_MESSAGE],
                    'Reject all',
                    'Let me choose',
                    'Privacy policy',
                    'We have updated our cookies',
                    StoreBannerTexts::PHRASES[StoreBannerTexts::XML_PATH_RENEWAL_MESSAGE],
                    'Your browser asked us not to track you, so only necessary cookies are in use.',
                ],
            ]],
            $translator->calls
        );
    }

    public function testWithEveryTextSavedTheTranslatorIsNotCalled(): void
    {
        $translator = new PhraseTranslatorFake();
        $saved = [];
        foreach (array_keys(StoreBannerTexts::PHRASES) as $index => $path) {
            $saved[$path] = 'Saved ' . $index;
        }

        $texts = $this->reader(new ScopeConfigFake($saved), $translator)->forStore(self::STORE);

        self::assertSame([], $translator->calls);
        self::assertSame('Saved 0', $texts->getTitle());
        self::assertSame('Saved 9', $texts->getSavedMessage());
    }

    public function testEachReadAsksOncePerStoreAtTheStoreViewsScope(): void
    {
        $translator = new PhraseTranslatorFake();
        $config = new ScopeConfigFake();
        $reader = $this->reader($config, $translator);

        $reader->forStore(1);
        $reader->forStore(2);

        self::assertSame([1, 2], array_column($translator->calls, 0));
        foreach ($config->reads as [$path, $scope, $store]) {
            self::assertArrayHasKey($path, StoreBannerTexts::PHRASES);
            self::assertSame('store', $scope);
        }
        self::assertSame(
            array_merge(array_fill(0, 10, 1), array_fill(0, 10, 2)),
            array_column($config->reads, 2)
        );
    }

    public function testThePrivacyAddressIsTheStoresPage(): void
    {
        $privacyPage = new PrivacyPageFake([self::STORE => 'https://shop.example/de/privacy']);
        $reader = new StoreBannerTexts(
            new ScopeConfigFake(),
            new PhraseTranslatorFake(),
            $privacyPage,
            new BannerTextsFactoryFake()
        );

        self::assertSame('https://shop.example/de/privacy', $reader->forStore(self::STORE)->getPrivacyUrl());
        self::assertSame('', $reader->forStore(9)->getPrivacyUrl());
        self::assertSame([self::STORE, 9], $privacyPage->stores);
    }

    private function reader(ScopeConfigFake $config, PhraseTranslatorFake $translator): StoreBannerTexts
    {
        return new StoreBannerTexts($config, $translator, new PrivacyPageFake(), new BannerTextsFactoryFake());
    }
}
