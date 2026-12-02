<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel;

use Hryvinskyi\ConfigurationFields\Model\Colour\HexColourFormat;
use Hryvinskyi\CookieConsent\Api\Data\BannerTextsInterface;
use Hryvinskyi\CookieConsent\Model\Config\BannerSettings;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BannerTextsFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BannerTextsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\ViewModel\FooterLink;
use Magento\Framework\Escaper;
use PHPUnit\Framework\TestCase;

/**
 * The footer item's view model shows the link only for the store whose trigger is the footer, words it, and sends a
 * visitor without script to the store's privacy page, or nowhere when the store has none
 */
class FooterLinkTest extends TestCase
{
    public function testItIsShownWhenTheStoreChoseTheFooterLink(): void
    {
        self::assertTrue($this->viewModel('footer', '')->isShown());
    }

    public function testItIsNotShownForTheFloatingButton(): void
    {
        self::assertFalse($this->viewModel('float', '')->isShown());
    }

    public function testItIsNotShownWhenNothingIsStored(): void
    {
        self::assertFalse($this->viewModel(null, '')->isShown(), 'The shipped default is the floating button.');
    }

    public function testTheTriggerIsReadForTheCurrentStore(): void
    {
        $config = new ScopeConfigFake([BannerSettings::XML_PATH_TRIGGER => 'footer']);
        $viewModel = $this->over($config, new BannerTextsFake($this->texts('')), 5);

        $viewModel->isShown();

        self::assertSame([[BannerSettings::XML_PATH_TRIGGER, 'store', 5]], $config->reads);
    }

    public function testTheLabelIsThePhrase(): void
    {
        self::assertSame('Cookie settings', $this->viewModel('footer', '')->label());
    }

    public function testTheAddressIsTheStoresPrivacyPage(): void
    {
        self::assertSame(
            'https://shop.example/privacy-policy',
            $this->viewModel('footer', 'https://shop.example/privacy-policy')->address()
        );
    }

    public function testWithoutAPrivacyPageTheAddressIsAnEmptyAnchor(): void
    {
        self::assertSame('#', $this->viewModel('footer', '')->address());
    }

    public function testTheTextsAreReadForTheCurrentStore(): void
    {
        $texts = new BannerTextsFake($this->texts(''));

        $this->over(new ScopeConfigFake([]), $texts, 7)->address();

        self::assertSame([7], $texts->stores);
    }

    public function testTheTemplateGetsTheEscaperItWasGiven(): void
    {
        $escaper = new Escaper();
        $viewModel = new FooterLink(
            new BannerSettings(new ScopeConfigFake([]), new HexColourFormat()),
            new BannerTextsFake($this->texts('')),
            new RequestFake(1),
            $escaper
        );

        self::assertSame($escaper, $viewModel->escaper());
    }

    private function viewModel(?string $trigger, string $privacyUrl): FooterLink
    {
        return $this->over(
            new ScopeConfigFake($trigger === null ? [] : [BannerSettings::XML_PATH_TRIGGER => $trigger]),
            new BannerTextsFake($this->texts($privacyUrl)),
            1
        );
    }

    private function over(ScopeConfigFake $config, BannerTextsFake $texts, int $storeId): FooterLink
    {
        return new FooterLink(
            new BannerSettings($config, new HexColourFormat()),
            $texts,
            new RequestFake($storeId),
            new Escaper()
        );
    }

    private function texts(string $privacyUrl): BannerTextsInterface
    {
        return (new BannerTextsFactoryFake())->create(
            'Title',
            'Message',
            'Accept',
            'Reject',
            'Choose',
            'Link',
            $privacyUrl,
            'Renewal',
            'Renewal message',
            'Signal',
            'Saved'
        );
    }
}
