<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\ConfigurationFields\Model\Colour\HexColourFormat;
use Hryvinskyi\CookieConsent\Block\PolicyTemplate;
use Hryvinskyi\CookieConsent\Model\Config\BannerSettings;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BannerTextsFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BannerTextsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\ViewModel\FooterLink;
use Magento\Framework\Escaper;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The footer's cookie settings item rendered through a real block and escaper: an item of the footer's link list
 * with the page's preferences action that goes to the store's privacy page, printed for the store whose trigger is
 * the footer link and not for the floating button
 */
#[AppArea('frontend')]
class FooterLinkTemplateTest extends TestCase
{
    /**
     * The names of the blocks a test added to the shared layout
     *
     * @var list<string>
     */
    private array $blocks = [];

    protected function tearDown(): void
    {
        foreach ($this->blocks as $name) {
            $this->layout()->unsetElement($name);
        }
        $this->blocks = [];
    }

    public function testTheFooterStylePrintsAnItemOfTheLinkListWithTheActionAndThePrivacyPage(): void
    {
        $html = $this->render('footer', 'https://shop.example/privacy-policy?a=1&b=2');

        self::assertMatchesRegularExpression(
            '#<li class="nav item">\s*<a href="https://shop\.example/privacy-policy\?a=1&amp;b=2"\s+'
            . 'data-consent-action="preferences">Cookie settings</a>\s*</li>#',
            $html
        );
    }

    public function testWithoutAPrivacyPageTheLinkIsAnEmptyAnchor(): void
    {
        self::assertStringContainsString('<a href="#"', $this->render('footer', ''));
    }

    public function testTheFloatingButtonPrintsNothing(): void
    {
        self::assertSame('', trim($this->render('float', 'https://shop.example/privacy-policy')));
    }

    public function testWithoutItsViewModelTheTemplatePrintsNothing(): void
    {
        $block = $this->block();

        self::assertSame('', trim($block->toHtml()));
    }

    public function testTheBlockIsTheStoresPolicyTemplate(): void
    {
        self::assertInstanceOf(PolicyTemplate::class, $this->block());
    }

    private function render(string $trigger, string $privacyUrl): string
    {
        $texts = (new BannerTextsFactoryFake())->create(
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
        $escaper = Bootstrap::getObjectManager()->get(Escaper::class);
        self::assertInstanceOf(Escaper::class, $escaper);
        $block = $this->block();
        $block->setData('link', new FooterLink(
            new BannerSettings(
                new ScopeConfigFake([BannerSettings::XML_PATH_TRIGGER => $trigger]),
                new HexColourFormat()
            ),
            new BannerTextsFake($texts),
            new RequestFake(1),
            $escaper
        ));

        return $block->toHtml();
    }

    private function block(): PolicyTemplate
    {
        $block = $this->layout()->createBlock(PolicyTemplate::class);
        self::assertInstanceOf(PolicyTemplate::class, $block);
        $block->setTemplate('Hryvinskyi_CookieConsent::footer/settings-link.phtml');
        $this->blocks[] = $block->getNameInLayout();

        return $block;
    }

    private function layout(): LayoutInterface
    {
        $layout = Bootstrap::getObjectManager()->get(LayoutInterface::class);
        self::assertInstanceOf(LayoutInterface::class, $layout);

        return $layout;
    }
}
