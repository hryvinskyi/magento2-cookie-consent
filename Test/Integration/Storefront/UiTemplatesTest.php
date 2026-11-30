<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use Hryvinskyi\CookieConsent\ViewModel\UiTemplates;
use Magento\Framework\Escaper;
use Magento\Framework\Phrase;
use Magento\Framework\Phrase\RendererInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The consent UI templates rendered through a real block and escaper, with a translation that answers markup: each
 * holds the layers, slots and hooks the shared template vector names, every fixed phrase is escaped for the context
 * it is printed in, "Accept all" and "Reject all" share one class, and nothing carries a style or a script
 */
#[AppArea('frontend')]
class UiTemplatesTest extends TestCase
{
    private const TEMPLATES = [
        'hryvinskyi-cookie-consent-banner' => 'Hryvinskyi_CookieConsent::ui/banner.phtml',
        'hryvinskyi-cookie-consent-trigger' => 'Hryvinskyi_CookieConsent::ui/trigger.phtml',
    ];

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

    protected function setUp(): void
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
    }

    protected function tearDown(): void
    {
        if ($this->renderer !== null) {
            Phrase::setRenderer($this->renderer);
        }
        foreach ($this->blocks as $name) {
            $this->layout()->unsetElement($name);
        }
        $this->blocks = [];
    }

    public function testEachTemplateHoldsTheLayersSlotsAndHooksOfTheContract(): void
    {
        foreach (Vectors::records(Vectors::load('ui-templates'), 'templates') as $template) {
            $id = Vectors::string($template, 'id');
            $xpath = $this->rendered(self::TEMPLATES[$id] ?? '');
            $element = $this->single($xpath, '//template[@id="' . $id . '"]', $id);

            foreach (Vectors::records($template, 'layers') as $layer) {
                $name = Vectors::string($layer, 'layer');
                $root = $this->single($xpath, './*[@data-cc-layer="' . $name . '"]', $id . ' ' . $name, $element);
                $what = $id . ' ' . $name;

                self::assertContains('hryvinskyi-cc', explode(' ', $root->getAttribute('class')), $what);
                self::assertSame(Vectors::string($layer, 'role'), $root->getAttribute('role'), $what);
                self::assertSame(
                    Vectors::string($layer, 'source'),
                    $root->getAttribute('data-consent-source'),
                    $what
                );
                $slots = $this->elements($xpath, './/*[@data-consent-text]', $root);
                self::assertSame(Vectors::strings($layer, 'slots'), array_map(
                    static fn (\DOMElement $slot): string => $slot->getAttribute('data-consent-text'),
                    $slots
                ), $what);
                foreach ($slots as $slot) {
                    self::assertSame('', $slot->textContent, $what . ': a slot is empty.');
                }
                self::assertSame(Vectors::strings($layer, 'actions'), array_map(
                    static fn (\DOMElement $hook): string => $hook->getAttribute('data-consent-action'),
                    $this->elements($xpath, './/*[@data-consent-action]', $root)
                ), $what);
                foreach (Vectors::strings($layer, 'hooks') as $hook) {
                    self::assertCount(1, $this->elements($xpath, './/*[@' . $hook . ']', $root), $what . ' ' . $hook);
                }
            }
        }
    }

    public function testAcceptAllAndRejectAllShareOneClass(): void
    {
        $xpath = $this->rendered(self::TEMPLATES['hryvinskyi-cookie-consent-banner']);

        $accept = $this->single($xpath, '//*[@data-consent-action="accept-all"]', 'Accept all');
        $reject = $this->single($xpath, '//*[@data-consent-action="reject-all"]', 'Reject all');

        self::assertNotSame('', $accept->getAttribute('class'));
        self::assertSame($accept->getAttribute('class'), $reject->getAttribute('class'));
    }

    public function testEveryFixedPhraseIsEscapedForItsContext(): void
    {
        $banner = $this->html(self::TEMPLATES['hryvinskyi-cookie-consent-banner']);
        $trigger = $this->html(self::TEMPLATES['hryvinskyi-cookie-consent-trigger']);

        self::assertStringContainsString('&lt;i&gt;&quot;Change&quot;&amp;&lt;/i&gt;', $banner);
        self::assertStringContainsString('&lt;i&gt;&quot;OK&quot;&amp;&lt;/i&gt;', $banner);
        self::assertStringContainsString('&lt;i&gt;&quot;Cookie settings&quot;&amp;&lt;/i&gt;', $trigger);
        self::assertStringNotContainsString('<i>', $banner . $trigger);

        $xpath = $this->rendered(self::TEMPLATES['hryvinskyi-cookie-consent-trigger']);
        $button = $this->single($xpath, '//*[@data-cc-layer="trigger"]//button', 'the floating button');
        self::assertSame('<i>"Cookie settings"&</i>', $button->getAttribute('aria-label'));
        self::assertSame('<i>"Cookie settings"&</i>', trim($button->textContent));
    }

    public function testNothingCarriesAStyleOrAScriptAndEveryIconIsHidden(): void
    {
        foreach (self::TEMPLATES as $id => $file) {
            $xpath = $this->rendered($file);

            self::assertCount(0, $this->elements($xpath, '//*[@style]'), $id);
            self::assertCount(0, $this->elements($xpath, '//script'), $id);
            $handlers = $xpath->query('//@*[starts-with(name(), "on")]');
            self::assertNotFalse($handlers);
            self::assertSame(0, $handlers->length, $id . ': no element carries an event handler.');
            foreach ($this->elements($xpath, '//svg') as $icon) {
                $hidden = $icon->getAttribute('aria-hidden') === 'true'
                    || ($icon->parentNode instanceof \DOMElement
                        && $icon->parentNode->getAttribute('aria-hidden') === 'true');
                self::assertTrue($hidden, $id . ': an icon is hidden from assistive technology.');
            }
        }
    }

    public function testWithoutItsViewModelATemplatePrintsNothing(): void
    {
        foreach (self::TEMPLATES as $file) {
            $block = $this->block();
            $block->setTemplate($file);

            self::assertSame('', trim($block->toHtml()), $file);
        }
    }

    /**
     * The template rendered through a block that has its view model
     *
     * @param string $file
     * @return string
     */
    private function html(string $file): string
    {
        $block = $this->block();
        $block->setTemplate($file);
        $escaper = Bootstrap::getObjectManager()->get(Escaper::class);
        self::assertInstanceOf(Escaper::class, $escaper);
        $block->setData('templates', new UiTemplates($escaper));
        $html = $block->toHtml();
        self::assertNotSame('', trim($html), $file . ' renders.');

        return $html;
    }

    /**
     * @param string $file
     * @return \DOMXPath
     */
    private function rendered(string $file): \DOMXPath
    {
        // Rendered first: the first render loads configuration, which resets the parser's error handling.
        $html = $this->html($file);
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML('<?xml encoding="utf-8"?><html><body>' . $html . '</body></html>');
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        self::assertTrue($loaded, $file . ' parses.');

        return new \DOMXPath($document);
    }

    /**
     * @param \DOMXPath $xpath
     * @param string $query
     * @param \DOMNode|null $context
     * @return list<\DOMElement>
     */
    private function elements(\DOMXPath $xpath, string $query, ?\DOMNode $context = null): array
    {
        $found = $xpath->query($query, $context);
        self::assertNotFalse($found, $query);
        $elements = [];
        foreach ($found as $node) {
            if ($node instanceof \DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }

    /**
     * @param \DOMXPath $xpath
     * @param string $query
     * @param string $what
     * @param \DOMNode|null $context
     * @return \DOMElement
     */
    private function single(\DOMXPath $xpath, string $query, string $what, ?\DOMNode $context = null): \DOMElement
    {
        $elements = $this->elements($xpath, $query, $context);
        self::assertCount(1, $elements, $what);

        return $elements[0];
    }

    private function block(): Template
    {
        $block = $this->layout()->createBlock(Template::class);
        self::assertInstanceOf(Template::class, $block);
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
