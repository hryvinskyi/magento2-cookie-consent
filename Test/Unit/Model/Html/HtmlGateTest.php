<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Html;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\RuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Html\AttributeText;
use Hryvinskyi\CookieConsent\Model\Html\EmbedTagGate;
use Hryvinskyi\CookieConsent\Model\Html\HtmlGate;
use Hryvinskyi\CookieConsent\Model\Html\HtmlTagScanner;
use Hryvinskyi\CookieConsent\Model\Html\ScriptTagGate;
use Hryvinskyi\CookieConsent\Model\Html\StartTagWriter;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleDataFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleSetFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake\HtmlTagFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake\RuleSetFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The rewriter with the real scanner, the real gates and the real rule set: the held-back markup the storefront
 * opens, every other byte kept
 */
class HtmlGateTest extends TestCase
{
    private const TRACKER = 'https://tracker.example/t.js';

    public function testAMatchingExternalScriptIsHeldBackWithEveryOtherAttributeKept(): void
    {
        $html = '<p>x</p><script src="' . self::TRACKER . '" async nonce="abc123" integrity="sha384-xyz"'
            . " crossorigin=anonymous data-shop='1' defer></script><p>y</p>";

        self::assertSame(
            '<p>x</p><script type="text/plain" data-consent-category="marketing" src="' . self::TRACKER . '" async'
            . ' nonce="abc123" integrity="sha384-xyz" crossorigin=anonymous data-shop=\'1\' defer></script><p>y</p>',
            $this->gate($html, $this->rules())
        );
    }

    public function testAMatchingInlineScriptIsHeldBackWithItsTextUntouched(): void
    {
        $html = "<script nonce=\"n\">\n  window.statsQueue = window.statsQueue || [];\n"
            . "  statsQueue.push('pv');\n</script>";

        self::assertSame(
            "<script type=\"text/plain\" data-consent-category=\"statistics\" nonce=\"n\">\n"
            . "  window.statsQueue = window.statsQueue || [];\n  statsQueue.push('pv');\n</script>",
            $this->gate($html, $this->rules())
        );
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function classicTypes(): array
    {
        return [
            'text/javascript' => [
                '<script type="text/javascript" src="' . self::TRACKER . '"></script>',
                '<script data-consent-category="marketing" type="text/plain" src="' . self::TRACKER . '"></script>',
            ],
            'upper case, single quotes, spaces' => [
                "<script TYPE=' Application/JavaScript ' src=\"" . self::TRACKER . '"></script>',
                '<script data-consent-category="marketing" type="text/plain" src="' . self::TRACKER . '"></script>',
            ],
            'an empty type' => [
                '<script type src="' . self::TRACKER . '"></script>',
                '<script data-consent-category="marketing" type="text/plain" src="' . self::TRACKER . '"></script>',
            ],
            'a language attribute' => [
                '<script language="JavaScript" src="' . self::TRACKER . '"></script>',
                '<script type="text/plain" data-consent-category="marketing" language="JavaScript" src="'
                . self::TRACKER . '"></script>',
            ],
        ];
    }

    #[DataProvider('classicTypes')]
    public function testAClassicScriptsTypeIsReplacedAndNotKept(string $html, string $gated): void
    {
        self::assertSame($gated, $this->gate($html, $this->rules()));
    }

    public function testAModulesTypeMovesToTheConsentType(): void
    {
        self::assertSame(
            '<script data-consent-category="marketing" data-consent-type="module" type="text/plain" src="'
            . self::TRACKER . '"></script>',
            $this->gate('<script type="module" src="' . self::TRACKER . '"></script>', $this->rules())
        );
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function untouchedScripts(): array
    {
        return [
            'the opt-out marker' => ['<script data-consent-category="necessary" src="' . self::TRACKER . '"></script>'],
            'already held back' => [
                '<script type="text/plain" data-consent-category="marketing" src="' . self::TRACKER . '"></script>',
            ],
            'held back without a category' => ['<script type="text/plain" src="' . self::TRACKER . '"></script>'],
            'a JSON-LD block' => ['<script type="application/ld+json">{"url":"statsQueue.push("}</script>'],
            'a template' => ['<script type="text/x-magento-template"><iframe src="https://www.video.example/embed/1">'
                . '</iframe>statsQueue.push(</script>'],
            'a type with parameters' => ['<script type="text/javascript; charset=utf-8" src="' . self::TRACKER
                . '"></script>'],
            'a language that is not a script\'s' => [
                '<script language="vbscript" src="' . self::TRACKER . '"></script>',
            ],
            'no rule matches' => ['<script src="https://cdn.example/library.js"></script><script>run()</script>'],
            'a frame without an address' => ['<iframe srcdoc="<p>x</p>"></iframe>'],
            'a frame no rule names' => ['<iframe src="https://shop.example/e"></iframe>'],
            'a script inside a comment' => ['<!-- <script src="' . self::TRACKER . '"></script> -->'],
        ];
    }

    #[DataProvider('untouchedScripts')]
    public function testMarkupThatIsNotACandidateOrMatchesNoRuleIsByteIdentical(string $html): void
    {
        self::assertSame($html, $this->gate($html, $this->rules()));
    }

    public function testAMatchingFrameIsHeldBackWithItsLabelEscaped(): void
    {
        $html = '<iframe width="560" SRC="https://www.video.example/embed/abc?a=1&amp;b=2" allowfullscreen></iframe>';

        self::assertSame(
            '<iframe data-consent-category="marketing" data-consent-label="Video &quot;player&quot; &amp; more"'
            . ' width="560" data-consent-src="https://www.video.example/embed/abc?a=1&amp;b=2" allowfullscreen>'
            . '</iframe>',
            $this->gate($html, $this->rules())
        );
    }

    public function testAFrameWithoutALabelGetsNoLabelAttribute(): void
    {
        self::assertSame(
            '<iframe data-consent-category="preferences" data-consent-src=https://maps.example/embed/1></iframe>',
            $this->gate('<iframe src=https://maps.example/embed/1></iframe>', $this->rules())
        );
    }

    public function testEverySourceOfAFrameIsRenamed(): void
    {
        self::assertSame(
            '<iframe data-consent-category="preferences" data-consent-src="https://maps.example/embed/1"'
            . ' data-consent-src="https://maps.example/other"></iframe>',
            $this->gate(
                '<iframe src="https://maps.example/embed/1" src="https://maps.example/other"></iframe>',
                $this->rules()
            )
        );
    }

    public function testTwoMatchingTagsAroundOneThatMatchesNothing(): void
    {
        $html = '<head><script src="' . self::TRACKER . '"></script>'
            . '<script src="https://cdn.example/library.js"></script></head>'
            . '<body><iframe src="//www.video.example/embed/9"></iframe></body>';

        self::assertSame(
            '<head><script type="text/plain" data-consent-category="marketing" src="' . self::TRACKER . '"></script>'
            . '<script src="https://cdn.example/library.js"></script></head>'
            . '<body><iframe data-consent-category="marketing" data-consent-label="Video &quot;player&quot; &amp; more"'
            . ' data-consent-src="//www.video.example/embed/9"></iframe></body>',
            $this->gate($html, $this->rules())
        );
    }

    public function testAnAddressWrittenWithCharacterReferencesStillMatchesAndIsKeptAsWritten(): void
    {
        $html = '<script src="https&#x3A;//tracker&#46;example/t.js?a=1&amp;b=2"></script>'
            . '<iframe src="https://www.video&period;example/embed/1"></iframe>';

        self::assertSame(
            '<script type="text/plain" data-consent-category="marketing"'
            . ' src="https&#x3A;//tracker&#46;example/t.js?a=1&amp;b=2"></script>'
            . '<iframe data-consent-category="marketing" data-consent-label="Video &quot;player&quot; &amp; more"'
            . ' data-consent-src="https://www.video&period;example/embed/1"></iframe>',
            $this->gate($html, $this->rules())
        );
    }

    public function testTheRuleSetIsAskedAboutTheDecodedAddressOrTheExactText(): void
    {
        $rules = new RuleSetFake();
        $html = '<script src=" https://a.example/x.js?a=1&amp;b=2 "></script><script>  raw &amp; text </script>'
            . '<iframe src="https://b.example/e"></iframe><script type="application/json">{}</script>';

        $this->gate($html, $rules);

        self::assertSame(
            [
                ['script_src', ' https://a.example/x.js?a=1&b=2 '],
                ['script_inline', '  raw &amp; text '],
                ['embed_src', 'https://b.example/e'],
            ],
            $rules->asked
        );
    }

    public function testAMatchWritesNothingButTheHeldBackTagsWhicheverTheCategory(): void
    {
        $html = '<script async src="https://anything.example/a.js"></script>';

        self::assertSame(
            '<script type="text/plain" data-consent-category="own_code" async src="https://anything.example/a.js">'
            . '</script>',
            $this->gate($html, new RuleSetFake('own_code', 'ignored for scripts'))
        );
    }

    public function testATagOfAnElementNoGateIsDeclaredForFailsLoudly(): void
    {
        $gate = new HtmlGate(new HtmlTagScanner(new HtmlTagFactoryFake()), ['script' => $this->scriptGate()]);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('No HTML gate is declared for the element "iframe".');

        $gate->gate('<iframe src="https://maps.example/e"></iframe>', new RuleSetFake());
    }

    public function testAnItemThatIsNotAGateIsRefused(): void
    {
        $this->expectException(\LogicException::class);

        new HtmlGate(new HtmlTagScanner(new HtmlTagFactoryFake()), ['script' => new \stdClass()]);
    }

    /**
     * The store's rules of these tests
     *
     * @return RuleSetInterface
     */
    private function rules(): RuleSetInterface
    {
        $patterns = new RulePatternFactoryFake();
        $data = new BlockingRuleDataFactoryFake();
        $rules = [];
        foreach ([
            [RuleTarget::ScriptSrc, 'tracker.example', 'marketing', 'Ads'],
            [RuleTarget::ScriptInline, 'statsQueue.push(', 'statistics', ''],
            [RuleTarget::EmbedSrc, 'www.video.example/embed/', 'marketing', 'Video "player" & more'],
            [RuleTarget::EmbedSrc, 'maps.example', 'preferences', ''],
        ] as [$target, $pattern, $category, $label]) {
            $rules[] = $data->create($patterns->create($target, $pattern), $category, $label);
        }

        return (new RuleSetFactoryFake())->create($rules);
    }

    private function gate(string $html, RuleSetInterface $rules): string
    {
        return (new HtmlGate(new HtmlTagScanner(new HtmlTagFactoryFake()), [
            'script' => $this->scriptGate(),
            'iframe' => new EmbedTagGate(new AttributeText(), new StartTagWriter(new AttributeText())),
        ]))->gate($html, $rules);
    }

    private function scriptGate(): ScriptTagGate
    {
        return new ScriptTagGate(new AttributeText(), new StartTagWriter(new AttributeText()));
    }
}
