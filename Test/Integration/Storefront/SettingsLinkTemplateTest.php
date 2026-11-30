<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\CookieConsent\Block\Widget\SettingsLink;
use Magento\Framework\Phrase;
use Magento\Framework\Phrase\RendererInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The cookie settings link widget rendered through a real block and escaper: a button that carries the page's
 * preferences action, worded "Cookie settings" unless the merchant wrote a label, or a link to the address the
 * merchant gave when it is one a visitor can safely follow, with every value escaped for the context it is printed in
 */
#[AppArea('frontend')]
class SettingsLinkTemplateTest extends TestCase
{
    /**
     * The names of the blocks a test added to the shared layout
     *
     * @var list<string>
     */
    private array $blocks = [];

    /**
     * @var RendererInterface|null
     */
    private ?RendererInterface $renderer = null;

    protected function tearDown(): void
    {
        if ($this->renderer !== null) {
            Phrase::setRenderer($this->renderer);
            $this->renderer = null;
        }
        foreach ($this->blocks as $name) {
            $this->layout()->unsetElement($name);
        }
        $this->blocks = [];
    }

    public function testWithoutAnAddressItIsAButtonWithTheDefaultLabelAndThePreferencesAction(): void
    {
        $html = $this->render([]);

        self::assertMatchesRegularExpression(
            '#<button type="button"\s+class="hcc-settings-link"\s+'
            . 'data-consent-action="preferences">Cookie settings</button>#',
            $html
        );
        self::assertStringNotContainsString('<a ', $html);
    }

    public function testTheMerchantsLabelIsPrintedEscaped(): void
    {
        $html = $this->render(['label' => '  <i>Manage</i> & "more"  ']);

        self::assertStringContainsString('>&lt;i&gt;Manage&lt;/i&gt; &amp; &quot;more&quot;</button>', $html);
        self::assertStringNotContainsString('<i>', $html);
    }

    public function testWithAnAddressItIsALinkThatCarriesTheSameAction(): void
    {
        $html = $this->render(['label' => 'Manage', 'address' => 'https://shop.example/privacy-policy?a=1&b=2']);

        self::assertMatchesRegularExpression(
            '#<a class="hcc-settings-link"\s+href="https://shop\.example/privacy-policy\?a=1&amp;b=2"\s+'
            . 'data-consent-action="preferences">Manage</a>#',
            $html
        );
        self::assertStringNotContainsString('<button', $html);
    }

    public function testAnAddressAVisitorCannotSafelyFollowMakesItAButton(): void
    {
        foreach (['javascript:alert(1)', '//elsewhere.example/x', 'privacy', 'data:text/html,x'] as $address) {
            $html = $this->render(['address' => $address]);

            self::assertStringContainsString('<button', $html, $address);
            self::assertStringNotContainsString('javascript:', $html, $address);
            self::assertStringNotContainsString('elsewhere.example', $html, $address);
        }
    }

    public function testTheFixedPhraseIsEscapedForItsContext(): void
    {
        $this->renderer = Phrase::getRenderer();
        Phrase::setRenderer(new class implements RendererInterface {
            /**
             * @param array<mixed> $source
             * @param array<mixed> $arguments
             * @return string
             */
            public function render(array $source, array $arguments): string
            {
                $text = end($source);

                return '<i>"' . (is_string($text) ? $text : '') . '"&</i>';
            }
        });

        $html = $this->render([]);

        self::assertStringNotContainsString('<i>', $html);
        self::assertStringContainsString('&lt;i&gt;&quot;Cookie settings&quot;&amp;&lt;/i&gt;', $html);
    }

    public function testNothingCarriesAnIdAStyleAnEventHandlerOrAScript(): void
    {
        $html = $this->render(['label' => 'Manage', 'address' => '/privacy-policy']);

        self::assertDoesNotMatchRegularExpression('#\s(id|style|on\w+)=#', $html);
        self::assertStringNotContainsString('<script', $html);
    }

    public function testWithoutItsViewModelTheTemplatePrintsNothing(): void
    {
        $block = $this->layout()->createBlock(Template::class);
        $this->blocks[] = $block->getNameInLayout();
        $block->setTemplate('Hryvinskyi_CookieConsent::widget/settings-link.phtml');

        self::assertSame('', trim($block->toHtml()));
    }

    /**
     * The widget rendered with the parameters a merchant gave it
     *
     * @param array<string, string> $parameters
     * @return string
     */
    private function render(array $parameters): string
    {
        $block = $this->layout()->createBlock(SettingsLink::class, '', ['data' => $parameters]);
        $this->blocks[] = $block->getNameInLayout();
        $html = $block->toHtml();
        self::assertNotSame('', trim($html), 'The widget renders.');

        return $html;
    }

    private function layout(): LayoutInterface
    {
        $layout = Bootstrap::getObjectManager()->get(LayoutInterface::class);
        self::assertInstanceOf(LayoutInterface::class, $layout);

        return $layout;
    }
}
