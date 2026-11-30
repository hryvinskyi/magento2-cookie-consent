<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Html;

use Hryvinskyi\CookieConsent\Api\BlockingRuleDataFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\RulePatternFactoryInterface;
use Hryvinskyi\CookieConsent\Api\RuleSetFactoryInterface;
use Hryvinskyi\CookieConsent\Api\RuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Html\GateSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Html\HtmlGateInterface;
use Hryvinskyi\CookieConsent\Model\Html\HtmlTagScannerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The gate's ports resolve through the real container: the rewriter with its declared gates, the scanner with the
 * generated factory of the start tag value, and the setting with its shipped default
 */
#[AppArea('frontend')]
class HtmlGateWiringTest extends TestCase
{
    public function testTheContainersGateHoldsBackAScriptAndAFrameAndKeepsTheRest(): void
    {
        $html = '<!doctype html><html><head><script src="https://tracker.example/t.js" nonce="n"></script>'
            . '<script type="application/ld+json">{"a":"b"}</script></head><body>'
            . '<iframe src="https://www.video.example/embed/1"></iframe><p>Ціна</p></body></html>';

        self::assertSame(
            '<!doctype html><html><head><script type="text/plain" data-consent-category="marketing"'
            . ' src="https://tracker.example/t.js" nonce="n"></script>'
            . '<script type="application/ld+json">{"a":"b"}</script></head><body>'
            . '<iframe data-consent-category="marketing" data-consent-label="Video player"'
            . ' data-consent-src="https://www.video.example/embed/1"></iframe><p>Ціна</p></body></html>',
            $this->get(HtmlGateInterface::class)->gate($html, $this->rules())
        );
    }

    public function testADocumentNoRuleMatchesComesBackAsTheSameBytes(): void
    {
        $html = '<script src="https://cdn.example/a.js"></script><iframe src="https://maps.example/e"></iframe>';

        self::assertSame($html, $this->get(HtmlGateInterface::class)->gate($html, $this->rules()));
    }

    public function testTheScannerReportsTagsBuiltThroughTheContainer(): void
    {
        $tags = $this->get(HtmlTagScannerInterface::class)->scan('<p></p><script async src="a.js"></script>');

        self::assertCount(1, $tags);
        self::assertSame('script', $tags[0]->getName());
        self::assertSame('a.js', $tags[0]->attribute('src'));
        self::assertSame(7, $tags[0]->getStart());
    }

    public function testTheScriptGuardIsOnByDefault(): void
    {
        self::assertTrue($this->get(GateSettingsInterface::class)->guardsCreatedScripts(1));
    }

    #[Config('hryvinskyi_cookie_consent/gate/script_guard', '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheScriptGuardCanBeTurnedOffForAStore(): void
    {
        self::assertFalse($this->get(GateSettingsInterface::class)->guardsCreatedScripts(1));
    }

    private function rules(): RuleSetInterface
    {
        $patterns = $this->get(RulePatternFactoryInterface::class);
        $data = $this->get(BlockingRuleDataFactoryInterface::class);

        return $this->get(RuleSetFactoryInterface::class)->create([
            $data->create($patterns->create(RuleTarget::ScriptSrc, 'tracker.example'), 'marketing', 'Ads'),
            $data->create(
                $patterns->create(RuleTarget::EmbedSrc, 'www.video.example/embed/'),
                'marketing',
                'Video player'
            ),
        ]);
    }

    /**
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function get(string $type): object
    {
        $instance = Bootstrap::getObjectManager()->get($type);
        self::assertInstanceOf($type, $instance);

        return $instance;
    }
}
