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
use Hryvinskyi\CookieConsent\Block\PolicyTemplate;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationCategory;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationData;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationTracker;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Hryvinskyi\CookieConsent\ViewModel\Declaration;
use Magento\Framework\Escaper;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The declaration template rendered through a real block and escaper, its view model reading a fixed declaration:
 * every value is escaped for the context it is printed in, a provider is linked only to an https address and opens
 * in a new context without handing over the page, an empty category says so, and nothing carries an id, a style or
 * a script
 */
#[AppArea('frontend')]
class DeclarationTemplateTest extends TestCase
{
    private const TEMPLATE = 'Hryvinskyi_CookieConsent::declaration/list.phtml';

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

    public function testEveryValueIsEscapedForItsContext(): void
    {
        $html = $this->render(new DeclarationData([
            new DeclarationCategory(new CategoryCodeGrammar(), 'necessary', true, 'Needed <i>always</i>', '', [
                new DeclarationTracker(
                    '<script>alert(1)</script>',
                    StorageKind::Cookie,
                    'Shop "&" Co',
                    'https://shop.example/privacy?a=1&b="x"',
                    '<img src=x onerror=alert(2)>',
                    '1 <day>'
                ),
            ]),
        ]));

        self::assertStringContainsString('<section data-consent-category="necessary">', $html);
        self::assertStringContainsString('<h3>Needed &lt;i&gt;always&lt;/i&gt;</h3>', $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        self::assertStringContainsString('&lt;img src=x onerror=alert(2)&gt;', $html);
        self::assertStringContainsString('1 &lt;day&gt;', $html);
        self::assertStringContainsString('Shop &quot;&amp;&quot; Co</a>', $html);
        self::assertMatchesRegularExpression(
            '#<a href="https://shop\.example/privacy\?a=1&amp;b=(&quot;|%22)x(&quot;|%22)"\s+target="_blank"\s+'
            . 'rel="noopener noreferrer">#',
            $html
        );
        self::assertStringNotContainsString('<script', $html);
        self::assertStringNotContainsString('<img', $html);
        self::assertStringNotContainsString('<i>', $html);
        self::assertStringContainsString('<td class="hcc-declaration__kind">Cookie</td>', $html);
        self::assertStringContainsString(
            '<span class="hcc-declaration__narrow">Kept for: 1 &lt;day&gt;</span>',
            $html,
            'How long a tracker is kept also reads as a phrase of its own, escaped.'
        );
    }

    public function testAProviderWhoseAddressIsNotHttpsIsPrintedAsTextWithoutALink(): void
    {
        $html = $this->render(new DeclarationData([
            new DeclarationCategory(new CategoryCodeGrammar(), 'statistics', false, 'Statistics', '', [
                new DeclarationTracker('_a', StorageKind::Cookie, 'Plain', 'http://plain.example', '', ''),
                new DeclarationTracker('_b', StorageKind::Pixel, 'Script', 'javascript:alert(3)', '', ''),
            ]),
        ]));

        self::assertStringNotContainsString('<a ', $html);
        self::assertStringNotContainsString('plain.example', $html);
        self::assertStringNotContainsString('javascript:', $html);
        self::assertStringContainsString('Plain', $html);
        self::assertStringContainsString('Script', $html);
        self::assertStringContainsString('<td class="hcc-declaration__kind">Tracking pixel</td>', $html);
        self::assertStringNotContainsString(
            'hcc-declaration__narrow',
            $html,
            'A tracker kept for no stated time has no phrase saying so.'
        );
    }

    public function testACategoryWithoutTrackersSaysSoAndHasNoTable(): void
    {
        $html = $this->render(new DeclarationData([
            new DeclarationCategory(new CategoryCodeGrammar(), 'marketing', false, 'Marketing', '', []),
        ]));

        self::assertStringContainsString('<section data-consent-category="marketing">', $html);
        self::assertStringContainsString('This category uses no cookies or other trackers.', $html);
        self::assertStringNotContainsString('<table', $html);
    }

    public function testTheTableHasItsFiveColumnsInOrderAndNothingCarriesAnIdAStyleOrAScript(): void
    {
        $html = $this->render(new DeclarationData([
            new DeclarationCategory(new CategoryCodeGrammar(), 'necessary', true, 'Necessary', '', [
                new DeclarationTracker('form_key', StorageKind::Cookie, 'Magento', '', 'Protects forms.', '1 day'),
            ]),
            new DeclarationCategory(new CategoryCodeGrammar(), 'marketing', false, 'Marketing', '', []),
        ]));

        if (preg_match_all('#<th scope="col">([^<]*)</th>#', $html, $headings) !== 5) {
            self::fail('The table does not have five column headings.');
        }
        self::assertSame(['Name', 'Provider', 'Purpose', 'Kept for', 'Kind'], $headings[1]);
        self::assertSame(2, substr_count($html, '<section '));
        self::assertDoesNotMatchRegularExpression('#\sid=#', $html);
        self::assertDoesNotMatchRegularExpression('#\sstyle=#', $html);
        self::assertStringNotContainsString('<script', $html);
    }

    public function testWithoutItsViewModelTheTemplatePrintsNothing(): void
    {
        $block = $this->block();
        $block->setTemplate(self::TEMPLATE);

        self::assertSame('', trim($block->toHtml()));
    }

    /**
     * The template rendered with a view model that reads the declaration given
     *
     * @param DeclarationDataInterface $declaration
     * @return string
     */
    private function render(DeclarationDataInterface $declaration): string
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
        $block = $this->block();
        $block->setTemplate(self::TEMPLATE);
        $escaper = Bootstrap::getObjectManager()->get(Escaper::class);
        self::assertInstanceOf(Escaper::class, $escaper);
        $block->setData('declaration', new Declaration($reader, $store, $escaper));

        return $block->toHtml();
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
