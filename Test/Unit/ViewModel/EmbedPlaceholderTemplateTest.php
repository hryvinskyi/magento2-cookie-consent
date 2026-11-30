<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontPolicyFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake\EscaperFake;
use Hryvinskyi\CookieConsent\ViewModel\EmbedPlaceholder;
use Magento\Framework\DataObject;
use Magento\Framework\Phrase;
use Magento\Framework\Phrase\RendererInterface;
use PHPUnit\Framework\TestCase;

/**
 * The template of a held-back embed's placeholder, rendered as the platform's template engine renders it, with the
 * view model reading fixed categories: it holds what the shared template vector names, one part per active category
 * in the store's order worded with the category's name as written, every value and fixed phrase escaped for the
 * context it is printed in, and nothing without its view model
 */
class EmbedPlaceholderTemplateTest extends TestCase
{
    private const MARKUP_NAME = '<b>Ads</b> & "more"';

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
    }

    public function testTheTemplateHoldsWhatTheSharedContractSays(): void
    {
        $contract = Vectors::load('ui-embed');
        $xpath = $this->rendered();
        $template = $this->single($xpath, '//template[@id="' . Vectors::string($contract, 'id') . '"]');
        $layer = $this->single(
            $xpath,
            './*[@data-cc-layer="' . Vectors::string($contract, 'layer') . '"]',
            $template
        );

        self::assertContains('hryvinskyi-cc', explode(' ', $layer->getAttribute('class')));
        self::assertSame(Vectors::string($contract, 'role'), $layer->getAttribute('role'));
        $fixed = Vectors::string($contract, 'fixed');
        foreach (Vectors::strings($contract, 'hooks') as $hook) {
            $carrier = $this->single($xpath, './/*[@' . $hook . ']', $layer);
            if ($hook === $fixed) {
                self::assertNotSame('', trim($carrier->textContent), $hook);
                continue;
            }
            self::assertSame('', trim($carrier->textContent), $hook);
        }
        foreach (Vectors::records($contract, 'phrases') as $phrase) {
            $carrier = $this->single($xpath, './/*[@' . Vectors::string($phrase, 'hook') . ']', $layer);
            foreach (Vectors::strings($phrase, 'attributes') as $attribute) {
                self::assertNotSame('', $carrier->getAttribute($attribute), $attribute);
            }
        }
        foreach (Vectors::strings($contract, 'buttons') as $hook) {
            $button = $this->single($xpath, './/*[@' . $hook . ']', $layer);
            self::assertSame('button', $button->nodeName, $hook);
            self::assertSame('button', $button->getAttribute('type'), $hook);
            self::assertFalse($button->hasAttribute('data-consent-action'), $hook);
        }
        foreach (Vectors::strings($contract, 'kinds') as $kind) {
            $icon = $this->single($xpath, './/*[@data-cc-icon="' . $kind . '"]', $layer);
            self::assertTrue($this->hiddenFromAssistiveTechnology($icon), $kind);
        }
        $parts = $this->elements(
            $xpath,
            './*[@data-cc-part="' . Vectors::string($contract, 'part') . '"]',
            $template
        );
        self::assertSame(['necessary', 'marketing', 'statistics'], array_map(
            static fn (\DOMElement $part): string => $part->getAttribute('data-cc-category'),
            $parts
        ));
        foreach ($parts as $part) {
            foreach (Vectors::strings($contract, 'partPhrases') as $attribute) {
                self::assertNotSame('', $part->getAttribute($attribute), $attribute);
            }
        }
        self::assertCount(0, $this->elements($xpath, '//*[@style]'));
        self::assertCount(0, $this->elements($xpath, '//script'));
        $handlers = $xpath->query('//@*[starts-with(name(), "on")]');
        self::assertInstanceOf(\DOMNodeList::class, $handlers);
        self::assertSame(0, $handlers->length, 'No element carries an event handler.');
    }

    public function testEachCategoryIsWordedWithItsNameAsTheStoreWritesIt(): void
    {
        $xpath = $this->rendered();

        $marketing = $this->single($xpath, '//*[@data-cc-part="category"][@data-cc-category="marketing"]');
        self::assertSame('Allow ' . self::MARKUP_NAME . ' cookies', $marketing->getAttribute('data-cc-phrase-allow'));
        self::assertSame(
            'To watch it, allow ' . self::MARKUP_NAME . ' cookies.',
            $marketing->getAttribute('data-cc-phrase-watch')
        );
        self::assertSame(
            'To see it, allow ' . self::MARKUP_NAME . ' cookies.',
            $marketing->getAttribute('data-cc-phrase-see')
        );
        $statistics = $this->single($xpath, '//*[@data-cc-part="category"][@data-cc-category="statistics"]');
        self::assertSame('Allow STATISTICS cookies', $statistics->getAttribute('data-cc-phrase-allow'));
        $text = $this->single($xpath, '//*[@data-cc-text]');
        self::assertSame(
            '%1 may then set cookies and receive data about your visit.',
            $text->getAttribute('data-cc-phrase-provider')
        );
    }

    public function testEveryValueIsEscapedForItsContext(): void
    {
        $html = $this->render(new DataObject(['placeholder' => $this->viewModel()]));

        self::assertStringNotContainsString('<b>', $html);
        self::assertStringContainsString('&lt;b&gt;Ads&lt;/b&gt; &amp; &quot;more&quot;', $html);
    }

    public function testEveryFixedPhraseIsEscapedForItsContext(): void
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

        $html = $this->render(new DataObject(['placeholder' => $this->viewModel()]));

        self::assertStringNotContainsString('<i>', $html);
        self::assertStringContainsString('&lt;i&gt;&quot;Cookie settings&quot;&amp;&lt;/i&gt;', $html);
        $xpath = $this->parse($html);
        $part = $this->single($xpath, '//*[@data-cc-part="category"][@data-cc-category="necessary"]');
        self::assertSame('<i>"Allow %1 cookies"&</i>', $part->getAttribute('data-cc-phrase-allow'));
    }

    public function testNothingIsPrintedWithoutTheViewModel(): void
    {
        self::assertSame('', trim($this->render(new DataObject())));
    }

    private function hiddenFromAssistiveTechnology(\DOMElement $element): bool
    {
        for ($node = $element; $node instanceof \DOMElement; $node = $node->parentNode) {
            if ($node->getAttribute('aria-hidden') === 'true') {
                return true;
            }
        }

        return false;
    }

    private function viewModel(): EmbedPlaceholder
    {
        $categories = new PolicyCategoryFactoryFake();
        $policies = new StorefrontPolicyFake((new PolicyFactoryFake())->create(ConsentModel::OptIn, 3, 31536000, [
            $categories->create('necessary', true, 'Necessary', ''),
            $categories->create('marketing', false, self::MARKUP_NAME, ''),
            $categories->create('statistics', false, 'STATISTICS', ''),
        ]));

        return new EmbedPlaceholder($policies, new RequestFake(1), new EscaperFake());
    }

    private function rendered(): \DOMXPath
    {
        return $this->parse($this->render(new DataObject(['placeholder' => $this->viewModel()])));
    }

    private function parse(string $html): \DOMXPath
    {
        $document = new \DOMDocument();
        self::assertTrue($document->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>',
            LIBXML_NOERROR
        ));

        return new \DOMXPath($document);
    }

    /**
     * Renders the template with the block it is handed, as the platform's template engine does
     *
     * @param DataObject $block
     * @return string
     */
    private function render(DataObject $block): string
    {
        $file = dirname(__DIR__, 3) . '/view/base/templates/ui/embed.phtml';
        $render = static function (string $file, DataObject $block): string {
            ob_start();
            try {
                include $file;
            } finally {
                $output = ob_get_clean();
            }

            return is_string($output) ? $output : '';
        };

        return $render($file, $block);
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
        self::assertInstanceOf(\DOMNodeList::class, $found);
        $elements = [];
        foreach ($found as $node) {
            self::assertInstanceOf(\DOMElement::class, $node);
            $elements[] = $node;
        }

        return $elements;
    }

    /**
     * @param \DOMXPath $xpath
     * @param string $query
     * @param \DOMNode|null $context
     * @return \DOMElement
     */
    private function single(\DOMXPath $xpath, string $query, ?\DOMNode $context = null): \DOMElement
    {
        $found = $this->elements($xpath, $query, $context);
        self::assertCount(1, $found, $query);
        $element = $found[0] ?? null;
        self::assertInstanceOf(\DOMElement::class, $element);

        return $element;
    }
}
