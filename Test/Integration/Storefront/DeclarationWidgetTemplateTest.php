<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\DeclarationInterface;
use Hryvinskyi\CookieConsent\Api\PolicyCacheTagInterface;
use Hryvinskyi\CookieConsent\Block\PolicyTemplate;
use Hryvinskyi\CookieConsent\Block\Widget\Declaration as DeclarationWidget;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationCategory;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationData;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationTracker;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use Hryvinskyi\CookieConsent\ViewModel\Declaration;
use Magento\Framework\Escaper;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The cookie declaration widget rendered through a real block and escaper, its view model reading a fixed
 * declaration: it holds what the shared widget vector names, prints every category in the store's order with its
 * description and the tracker table the declaration fragment prints, escapes every value for the context it is
 * printed in, leaves the card empty and hidden for the browser to fill, and carries the store's policy tag
 */
#[AppArea('frontend')]
class DeclarationWidgetTemplateTest extends TestCase
{
    private const NAME = '<b>Stats</b> & "more"';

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

    public function testTheWidgetHoldsWhatTheSharedContractSays(): void
    {
        $contract = Vectors::load('ui-declaration');
        $xpath = $this->rendered();

        $root = $this->single(
            $xpath,
            '//*[contains(concat(" ", normalize-space(@class), " "), " hryvinskyi-cc-declaration ")]',
            'widget'
        );
        self::assertSame(Vectors::strings($contract, 'root'), explode(' ', $root->getAttribute('class')));
        $spec = Vectors::map($contract['card'] ?? null, 'card');
        $card = $this->single($xpath, './/*[@data-consent-ui]', 'card', $root);
        self::assertSame(Vectors::string($spec, 'ui'), $card->getAttribute('data-consent-ui'));
        self::assertSame(Vectors::string($spec, 'source'), $card->getAttribute('data-consent-source'));
        self::assertTrue($card->hasAttribute('hidden'));
        foreach (Vectors::strings($contract, 'hooks') as $hook) {
            self::assertCount(1, $this->elements($xpath, './/*[@' . $hook . ']', $card), $hook);
        }
        foreach (Vectors::records($contract, 'phrases') as $phrase) {
            $hook = Vectors::string($phrase, 'hook');
            $carrier = $this->single($xpath, './/*[@' . $hook . ']', 'phrase carrier', $card);
            foreach (Vectors::strings($phrase, 'attributes') as $attribute) {
                self::assertNotSame('', $carrier->getAttribute($attribute), $attribute);
            }
        }
        $primary = $this->single($xpath, './/*[@data-cc-primary]', 'primary button', $card);
        self::assertSame('button', $primary->nodeName);
        self::assertSame(Vectors::string($contract, 'primaryAction'), $primary->getAttribute('data-consent-action'));
        self::assertSame($primary->getAttribute('data-cc-phrase-choose'), trim($primary->textContent));
        $withdraw = $this->single($xpath, './/*[@data-cc-withdraw]', 'withdraw button', $card);
        self::assertSame('button', $withdraw->nodeName);
        self::assertFalse($withdraw->hasAttribute('data-consent-action'));
        self::assertTrue($withdraw->hasAttribute('hidden'));
        self::assertSame(
            'status',
            $this->single($xpath, './/*[contains(@class, "hcc-decl__status")]', 'status region', $card)
                ->getAttribute('role')
        );
        self::assertSame('', trim($this->single($xpath, './/*[@data-cc-line]', 'line', $card)->textContent));
        $notice = $this->single($xpath, './/*[@data-cc-notice-text]', 'notice', $card);
        self::assertSame('', trim($notice->textContent));
        foreach ($this->elements($xpath, './/*[@data-cc-states]/*[@data-consent-category]', $card) as $entry) {
            $word = $this->single($xpath, './/*[@data-cc-word]', 'word', $entry);
            self::assertNotSame('', $word->getAttribute('data-cc-yes'));
            self::assertNotSame('', $word->getAttribute('data-cc-no'));
            self::assertSame('', $word->textContent);
        }
    }

    public function testTheCardHasOneEntryPerCategoryAndTheSectionsFollowInTheStoresOrder(): void
    {
        $xpath = $this->rendered();

        $entries = $this->elements($xpath, '//*[@data-cc-states]/*[@data-consent-category]');
        self::assertSame(['necessary', 'statistics', 'marketing'], array_map(
            static fn (\DOMElement $entry): string => $entry->getAttribute('data-consent-category'),
            $entries
        ));
        $sections = $this->elements($xpath, '//section[@data-consent-category]');
        self::assertSame(['necessary', 'statistics', 'marketing'], array_map(
            static fn (\DOMElement $section): string => $section->getAttribute('data-consent-category'),
            $sections
        ));
        $name = $this->single($xpath, '//*[@data-cc-states]/*[2]/*[1]', 'second name');
        self::assertSame(self::NAME, $name->textContent);
    }

    public function testEveryCategoryPrintsItsDescriptionAndTheDeclarationsTable(): void
    {
        $xpath = $this->rendered();

        $statistics = $this->single($xpath, '//section[@data-consent-category="statistics"]', 'statistics section');
        self::assertSame(
            'Counts <visits>.',
            $this->single($xpath, './p[contains(@class, "hcc-declaration__description")]', 'description', $statistics)
                ->textContent
        );
        $headings = $this->elements($xpath, './/table[contains(@class, "hcc-declaration__table")]//th', $statistics);
        self::assertSame(['Name', 'Provider', 'Purpose', 'Kept for', 'Kind'], array_map(
            static fn (\DOMElement $heading): string => $heading->textContent,
            $headings
        ));
        $tracker = $this->single($xpath, './/td[contains(@class, "hcc-declaration__name")]', 'name', $statistics);
        self::assertSame('_ga', $tracker->textContent);
        $marketing = $this->single($xpath, '//section[@data-consent-category="marketing"]', 'marketing section');
        self::assertCount(0, $this->elements($xpath, './/table', $marketing), 'No trackers, no table.');
        self::assertCount(
            0,
            $this->elements($xpath, './p[contains(@class, "hcc-declaration__description")]', $marketing),
            'An empty description is not printed.'
        );
    }

    public function testEveryValueIsEscapedForItsContext(): void
    {
        $html = $this->html();

        self::assertStringContainsString('&lt;b&gt;Stats&lt;/b&gt; &amp; &quot;more&quot;', $html);
        self::assertStringContainsString('Counts &lt;visits&gt;.', $html);
        self::assertStringNotContainsString('<b>', $html);
        self::assertStringNotContainsString('<visits>', $html);
    }

    public function testNothingCarriesAnIdAStyleAnEventHandlerOrAScriptAndEveryIconIsHidden(): void
    {
        $xpath = $this->rendered();

        self::assertCount(0, $this->elements($xpath, '//*[@id]'));
        self::assertCount(0, $this->elements($xpath, '//*[@style]'));
        self::assertCount(0, $this->elements($xpath, '//script'));
        $handlers = $xpath->query('//@*[starts-with(name(), "on")]');
        self::assertNotFalse($handlers);
        self::assertSame(0, $handlers->length, 'No element carries an event handler.');
        foreach ($this->elements($xpath, '//svg') as $icon) {
            self::assertSame('true', $icon->getAttribute('aria-hidden'));
        }
    }

    public function testNothingAboutTheVisitorIsPrinted(): void
    {
        $html = $this->html();

        self::assertDoesNotMatchRegularExpression(
            '/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i',
            $html,
            'No consent id.'
        );
    }

    public function testTheBlocksIdentityIsTheStoresPolicyTag(): void
    {
        $block = $this->block($this->viewModel($this->declaration()));
        $tag = Bootstrap::getObjectManager()->get(PolicyCacheTagInterface::class);
        $store = Bootstrap::getObjectManager()->get(CurrentStoreInterface::class);
        self::assertInstanceOf(PolicyCacheTagInterface::class, $tag);
        self::assertInstanceOf(CurrentStoreInterface::class, $store);

        self::assertSame([$tag->forStore($store->id())], $block->getIdentities());
    }

    public function testTheFragmentsOwnTemplateDoesNotPrintTheDescription(): void
    {
        $block = $this->layout()->createBlock(PolicyTemplate::class);
        $this->blocks[] = $block->getNameInLayout();
        $block->setTemplate('Hryvinskyi_CookieConsent::declaration/list.phtml');
        $block->setData('declaration', $this->viewModel($this->declaration()));

        self::assertStringNotContainsString('hcc-declaration__description', $block->toHtml());
    }

    public function testWithoutItsViewModelTheTemplatePrintsNothing(): void
    {
        $block = $this->layout()->createBlock(Template::class);
        $this->blocks[] = $block->getNameInLayout();
        $block->setTemplate('Hryvinskyi_CookieConsent::widget/declaration.phtml');

        self::assertSame('', trim($block->toHtml()));
    }

    private function declaration(): DeclarationDataInterface
    {
        $grammar = new CategoryCodeGrammar();

        return new DeclarationData([
            new DeclarationCategory($grammar, 'necessary', true, 'Necessary', 'Needed for the shop.', [
                new DeclarationTracker('form_key', StorageKind::Cookie, 'This shop', '', 'Protects forms.', '1 day'),
            ]),
            new DeclarationCategory($grammar, 'statistics', false, self::NAME, 'Counts <visits>.', [
                new DeclarationTracker(
                    '_ga',
                    StorageKind::Cookie,
                    'Google',
                    'https://policies.example',
                    'Counts.',
                    '2 years'
                ),
            ]),
            new DeclarationCategory($grammar, 'marketing', false, 'Marketing', '', []),
        ]);
    }

    private function viewModel(DeclarationDataInterface $declaration): Declaration
    {
        $reader = new class ($declaration) implements DeclarationInterface {
            public function __construct(private readonly DeclarationDataInterface $declaration)
            {
            }

            public function forStore(int $storeId): DeclarationDataInterface
            {
                return $this->declaration;
            }
        };
        $store = new class implements CurrentStoreInterface {
            public function id(): int
            {
                return 1;
            }
        };
        $escaper = Bootstrap::getObjectManager()->get(Escaper::class);
        self::assertInstanceOf(Escaper::class, $escaper);

        return new Declaration($reader, $store, $escaper);
    }

    private function block(Declaration $viewModel): DeclarationWidget
    {
        $block = $this->layout()->createBlock(DeclarationWidget::class, '', ['declaration' => $viewModel]);
        $this->blocks[] = $block->getNameInLayout();

        return $block;
    }

    private function html(): string
    {
        $html = $this->block($this->viewModel($this->declaration()))->toHtml();
        self::assertNotSame('', trim($html), 'The widget renders.');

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
        self::assertTrue($loaded, 'The widget parses.');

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

    private function single(\DOMXPath $xpath, string $query, string $what, ?\DOMNode $context = null): \DOMElement
    {
        $elements = $this->elements($xpath, $query, $context);
        self::assertCount(1, $elements, $what);

        return $elements[0];
    }

    private function layout(): LayoutInterface
    {
        $layout = Bootstrap::getObjectManager()->get(LayoutInterface::class);
        self::assertInstanceOf(LayoutInterface::class, $layout);

        return $layout;
    }
}
