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
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleEntryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleSetFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake\HtmlTagFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * What a held-back tag tells the storefront about the rule that held it: a stored rule's id on every gated tag, and
 * on an embed what its placeholder shows, or that it shows none
 */
class GatedTagAttributesTest extends TestCase
{
    public function testAStoredEmbedRuleWithAPlaceholderPrintsItsIdTitleAndProvider(): void
    {
        self::assertSame(
            '<iframe data-consent-category="marketing" data-consent-rule="4" data-consent-label="Example video"'
            . ' data-consent-provider="Example Video"'
            . ' data-consent-src="https://www.video.example.com/embed/x"></iframe>',
            $this->gate('<iframe src="https://www.video.example.com/embed/x"></iframe>')
        );
    }

    public function testAnEmptyTitleShowsTheRulesNameAndAnEmptyProviderIsLeftOut(): void
    {
        self::assertSame(
            '<iframe data-consent-category="statistics" data-consent-rule="5" data-consent-label="Store map"'
            . ' data-consent-src="https://maps.example.net/embed?q=1"></iframe>',
            $this->gate('<iframe src="https://maps.example.net/embed?q=1"></iframe>')
        );
    }

    public function testARuleWithoutAPlaceholderSaysSoAndPrintsNoTitleOrProvider(): void
    {
        self::assertSame(
            '<iframe data-consent-category="marketing" data-consent-rule="6" data-consent-placeholder="0"'
            . ' data-consent-src="https://player.example.org/v/1"></iframe>',
            $this->gate('<iframe src="https://player.example.org/v/1"></iframe>')
        );
    }

    public function testATitleIsEscapedAsAnAttributeValue(): void
    {
        self::assertSame(
            '<iframe data-consent-category="marketing" data-consent-rule="7"'
            . ' data-consent-label="&quot;Live&quot; &amp; &lt;more&gt;"'
            . ' data-consent-src="https://live.example.org/"></iframe>',
            $this->gate('<iframe src="https://live.example.org/"></iframe>')
        );
    }

    public function testAContributedEmbedRuleHasNoIdAndShowsItsLabel(): void
    {
        self::assertSame(
            '<iframe data-consent-category="preferences" data-consent-label="Chat window"'
            . ' data-consent-src="https://chat.example.com/w"></iframe>',
            $this->gate('<iframe src="https://chat.example.com/w"></iframe>')
        );
    }

    public function testAStoredScriptRulePrintsItsIdAndAContributedOneNone(): void
    {
        self::assertSame(
            '<script type="text/plain" data-consent-category="statistics" data-consent-rule="8"'
            . ' src="https://stats.example.com/s.js"></script>',
            $this->gate('<script src="https://stats.example.com/s.js"></script>')
        );
        self::assertSame(
            '<script type="text/plain" data-consent-category="marketing" src="https://ads.example.com/a.js"></script>',
            $this->gate('<script src="https://ads.example.com/a.js"></script>')
        );
    }

    public function testAStoredInlineRulePrintsItsId(): void
    {
        self::assertSame(
            '<script type="text/plain" data-consent-category="marketing" data-consent-rule="9">pixel("init")</script>',
            $this->gate('<script>pixel("init")</script>')
        );
    }

    private function gate(string $html): string
    {
        $text = new AttributeText();

        return (new HtmlGate(new HtmlTagScanner(new HtmlTagFactoryFake()), [
            'script' => new ScriptTagGate($text, new StartTagWriter($text)),
            'iframe' => new EmbedTagGate($text, new StartTagWriter($text)),
        ]))->gate($html, $this->rules());
    }

    private function rules(): RuleSetInterface
    {
        $patterns = new RulePatternFactoryFake();
        $entries = new RuleEntryFactoryFake();
        $contributed = new BlockingRuleDataFactoryFake();
        $rules = [];
        foreach ([
            [RuleTarget::EmbedSrc, 'www.video.example.com/embed', 'marketing', 'Example videos', 4, true,
                'Example video', 'Example Video'],
            [RuleTarget::EmbedSrc, 'maps.example.net', 'statistics', 'Store map', 5, true, '', ''],
            [RuleTarget::EmbedSrc, 'player.example.org', 'marketing', 'Player', 6, false, 'Video', 'Player Inc.'],
            [RuleTarget::EmbedSrc, 'live.example.org', 'marketing', 'Live', 7, true, '"Live" & <more>', ''],
            [RuleTarget::ScriptSrc, 'stats.example.com', 'statistics', 'Stats', 8, true, '', ''],
            [RuleTarget::ScriptInline, 'pixel("init")', 'marketing', 'Pixel', 9, true, '', ''],
        ] as [$target, $pattern, $category, $name, $id, $placeholder, $title, $provider]) {
            $rules[] = $entries->create(
                $patterns->create($target, $pattern),
                $category,
                $name,
                $id,
                $placeholder,
                $title,
                $provider
            );
        }
        $rules[] = $contributed->create(
            $patterns->create(RuleTarget::EmbedSrc, 'chat.example.com'),
            'preferences',
            'Chat window'
        );
        $rules[] = $contributed->create(
            $patterns->create(RuleTarget::ScriptSrc, 'ads.example.com'),
            'marketing',
            'Ads'
        );

        return (new RuleSetFactoryFake())->create($rules);
    }
}
