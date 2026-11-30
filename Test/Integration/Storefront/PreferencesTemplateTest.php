<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Block\PolicyTemplate;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BannerTextsFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BannerTextsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontPolicyFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationDataFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationReaderFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Fake\RuntimeAddressesFake;
use Hryvinskyi\CookieConsent\ViewModel\Preferences;
use Magento\Framework\Escaper;
use Magento\Framework\Phrase;
use Magento\Framework\Phrase\RendererInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The cookie settings template rendered through a real block and escaper, its view model reading fixed categories,
 * declaration and wording: it holds what the shared template vector names, one row per category in the store's
 * order with its count in the singular for one tracker, the essential row without a switch, every value escaped for
 * the context it is printed in, the store's Accept all and Reject all labels on one class, and no style or script
 */
#[AppArea('frontend')]
class PreferencesTemplateTest extends TestCase
{
    private const TEMPLATE = 'Hryvinskyi_CookieConsent::ui/preferences.phtml';
    private const MARKUP_NAME = '<b>Stats</b> & "more"';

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

    public function testTheTemplateHoldsWhatTheSharedContractSays(): void
    {
        $contract = Vectors::load('ui-preferences');
        $xpath = $this->rendered();
        $template = $this->single($xpath, '//template[@id="' . Vectors::string($contract, 'id') . '"]', 'template');
        $root = $this->single(
            $xpath,
            './*[@data-cc-layer="' . Vectors::string($contract, 'layer') . '"]',
            'layer',
            $template
        );

        self::assertContains('hryvinskyi-cc', explode(' ', $root->getAttribute('class')));
        self::assertSame(Vectors::string($contract, 'source'), $root->getAttribute('data-consent-source'));
        self::assertSame(
            'https://shop.example/store-1/cookie-consent/ui/declaration',
            $root->getAttribute('data-cc-declaration')
        );
        foreach (Vectors::strings($contract, 'hooks') as $hook) {
            self::assertCount(1, $this->elements($xpath, './/*[@' . $hook . ']', $root), $hook);
        }
        $panelRules = Vectors::map($contract['panel'] ?? null, 'panel');
        $panel = $this->single($xpath, './/*[@data-cc-panel]', 'panel', $root);
        $title = $this->single($xpath, './/*[@data-cc-title]', 'title', $root);
        self::assertSame(Vectors::string($panelRules, 'role'), $panel->getAttribute('role'));
        self::assertSame(Vectors::string($panelRules, 'modal'), $panel->getAttribute('aria-modal'));
        self::assertSame($title->getAttribute('id'), $panel->getAttribute('aria-labelledby'));
        self::assertSame('-1', $title->getAttribute('tabindex'));
        foreach (Vectors::strings($contract, 'phrases') as $hook) {
            $carrier = $this->single($xpath, './/*[@' . $hook . ']', $hook, $root);
            self::assertNotSame('', $carrier->getAttribute('data-cc-phrase'), $hook);
            self::assertSame('', $carrier->textContent, $hook);
        }
        self::assertSame(Vectors::strings($contract, 'actions'), array_map(
            static fn (\DOMElement $hook): string => $hook->getAttribute('data-consent-action'),
            $this->elements($xpath, './/*[@data-consent-action]', $root)
        ));
        foreach ($this->elements($xpath, './/*[@data-consent-category]', $root) as $row) {
            $disclosure = $this->single($xpath, './/*[@data-cc-disclosure]', 'disclosure', $row);
            $list = $this->single($xpath, './/*[@data-cc-list]', 'list', $row);
            self::assertSame('false', $disclosure->getAttribute('aria-expanded'));
            self::assertSame($list->getAttribute('id'), $disclosure->getAttribute('aria-controls'));
            self::assertTrue($list->hasAttribute('hidden'));
            self::assertSame('', $list->textContent);
        }
        foreach (Vectors::records($contract, 'parts') as $part) {
            $name = Vectors::string($part, 'part');
            $element = $this->single($xpath, './*[@data-cc-part="' . $name . '"]', $name, $template);
            self::assertSame(Vectors::string($part, 'role'), $element->getAttribute('role'), $name);
            foreach (Vectors::strings($part, 'hooks') as $hook) {
                self::assertCount(1, $this->elements($xpath, './/*[@' . $hook . ']', $element), $name . ' ' . $hook);
            }
        }
    }

    public function testOneRowPerCategoryInTheStoresOrderWithItsCount(): void
    {
        $xpath = $this->rendered();

        $rows = $this->elements($xpath, '//*[@data-cc-layer="preferences"]//*[@data-consent-category]');
        self::assertSame(['necessary', 'statistics', 'marketing'], array_map(
            static fn (\DOMElement $row): string => $row->getAttribute('data-consent-category'),
            $rows
        ));
        self::assertSame(['2 cookies', '1 cookie', '0 cookies'], array_map(
            fn (\DOMElement $row): string => trim(
                $this->single($xpath, './/*[@data-cc-disclosure]', 'disclosure', $row)->textContent
            ),
            $rows
        ));
    }

    public function testTheEssentialRowIsAlwaysOnWithoutASwitchAndEveryOtherHasOneOff(): void
    {
        $xpath = $this->rendered();
        $row = fn (string $code): \DOMElement => $this->single(
            $xpath,
            '//*[@data-consent-category="' . $code . '"]',
            $code
        );

        self::assertCount(0, $this->elements($xpath, './/*[@role="switch"]', $row('necessary')));
        self::assertStringContainsString('Always on', $row('necessary')->textContent);
        foreach (['statistics' => self::MARKUP_NAME, 'marketing' => 'Marketing'] as $code => $name) {
            $switch = $this->single($xpath, './/*[@role="switch"]', $code, $row($code));
            self::assertSame('button', $switch->nodeName);
            self::assertSame('button', $switch->getAttribute('type'));
            self::assertSame('false', $switch->getAttribute('aria-checked'));
            self::assertSame($name, $switch->getAttribute('aria-label'));
        }
    }

    public function testEveryValueIsEscapedForItsContext(): void
    {
        $html = $this->html();

        self::assertStringContainsString('&lt;b&gt;Stats&lt;/b&gt; &amp; &quot;more&quot;', $html);
        self::assertStringContainsString('Counts &lt;visits&gt;', $html);
        self::assertStringNotContainsString('<b>', $html);
        self::assertStringNotContainsString('<visits>', $html);
        $xpath = $this->rendered();
        $name = $this->single($xpath, '//*[@data-consent-category="statistics"]//h3', 'the name');
        self::assertSame(self::MARKUP_NAME, $name->textContent);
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

        $html = $this->html();

        self::assertStringNotContainsString('<i>', $html);
        self::assertStringContainsString('&lt;i&gt;&quot;Cookie settings&quot;&amp;&lt;/i&gt;', $html);
        self::assertStringContainsString('&lt;i&gt;&quot;Save my choice&quot;&amp;&lt;/i&gt;', $html);
        $xpath = $this->rendered();
        $close = $this->single($xpath, '//*[@data-cc-close]', 'Close');
        self::assertSame('<i>"Close"&</i>', $close->getAttribute('aria-label'));
        $chosen = $this->single($xpath, '//*[@data-cc-chosen]', 'the chosen-on line');
        self::assertSame('<i>"Chosen on %1 · Consent ID %2"&</i>', $chosen->getAttribute('data-cc-phrase'));
    }

    public function testAcceptAllAndRejectAllCarryTheStoresLabelsAndShareOneClass(): void
    {
        $xpath = $this->rendered();

        $accept = $this->single($xpath, '//*[@data-consent-action="accept-all"]', 'Accept all');
        $reject = $this->single($xpath, '//*[@data-consent-action="reject-all"]', 'Reject all');
        self::assertSame('Allow every cookie', $accept->textContent);
        self::assertSame('Only what is needed', $reject->textContent);
        self::assertNotSame('', $accept->getAttribute('class'));
        self::assertSame($accept->getAttribute('class'), $reject->getAttribute('class'));
    }

    public function testNothingCarriesAStyleOrAScriptAndEveryIconIsHidden(): void
    {
        $xpath = $this->rendered();

        self::assertCount(0, $this->elements($xpath, '//*[@style]'));
        self::assertCount(0, $this->elements($xpath, '//script'));
        $handlers = $xpath->query('//@*[starts-with(name(), "on")]');
        self::assertNotFalse($handlers);
        self::assertSame(0, $handlers->length, 'No element carries an event handler.');
        foreach ($this->elements($xpath, '//svg') as $icon) {
            $hidden = false;
            for ($node = $icon; $node instanceof \DOMElement; $node = $node->parentNode) {
                $hidden = $hidden || $node->getAttribute('aria-hidden') === 'true';
            }
            self::assertTrue($hidden, 'An icon is hidden from assistive technology.');
        }
    }

    public function testWithoutItsViewModelTheTemplatePrintsNothing(): void
    {
        $block = $this->block();
        $block->setTemplate(self::TEMPLATE);

        self::assertSame('', trim($block->toHtml()));
    }

    /**
     * The template rendered with a view model reading three categories, two of them declared
     *
     * @return string
     */
    private function html(): string
    {
        $categories = new PolicyCategoryFactoryFake();
        $policies = new StorefrontPolicyFake((new PolicyFactoryFake())->create(ConsentModel::OptIn, 4, 31536000, [
            $categories->create('necessary', true, 'Necessary', 'Needed for the shop.'),
            $categories->create('statistics', false, self::MARKUP_NAME, 'Counts <visits>.'),
            $categories->create('marketing', false, 'Marketing', 'Offers elsewhere.'),
        ]));
        $trackers = new DeclarationTrackerFactoryFake();
        $declared = new DeclarationCategoryFactoryFake();
        $declaration = new DeclarationReaderFake((new DeclarationDataFactoryFake())->create([
            $declared->create('necessary', true, 'Necessary', '', [
                $trackers->create('form_key', StorageKind::Cookie, 'This shop', '', '', ''),
                $trackers->create('PHPSESSID', StorageKind::Cookie, 'This shop', '', '', ''),
            ]),
            $declared->create('statistics', false, 'Statistics', '', [
                $trackers->create('_ga', StorageKind::Cookie, 'Google', '', '', ''),
            ]),
        ]));
        $texts = new BannerTextsFake((new BannerTextsFactoryFake())->create(
            'We use cookies',
            'A message.',
            'Allow every cookie',
            'Only what is needed',
            'Let me choose',
            'Privacy policy',
            '',
            'Renewed',
            'Renewed message.',
            'Signal applied.',
            'Saved.'
        ));
        $escaper = Bootstrap::getObjectManager()->get(Escaper::class);
        self::assertInstanceOf(Escaper::class, $escaper);
        $block = $this->block();
        $block->setTemplate(self::TEMPLATE);
        $block->setData('preferences', new Preferences(
            $policies,
            $declaration,
            $texts,
            new RuntimeAddressesFake(),
            new RequestFake(1),
            $escaper
        ));
        $html = $block->toHtml();
        self::assertNotSame('', trim($html), 'The template renders.');

        return $html;
    }

    private function rendered(): \DOMXPath
    {
        $html = $this->html();
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML('<?xml encoding="utf-8"?><html><body>' . $html . '</body></html>');
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        self::assertTrue($loaded, 'The template parses.');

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

    private function block(): PolicyTemplate
    {
        $block = $this->layout()->createBlock(PolicyTemplate::class);
        self::assertInstanceOf(PolicyTemplate::class, $block);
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
