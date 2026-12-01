<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check;

use Hryvinskyi\CookieConsent\Model\Check\PageMarkup;
use Hryvinskyi\CookieConsent\Model\Runtime\File\RuntimeFileAddress;
use PHPUnit\Framework\TestCase;

/**
 * What a page's HTML holds: the runtime and its settings element, and the gated scripts and embeds
 */
class PageMarkupTest extends TestCase
{
    public function testAPageThatLoadsTheRuntimeFileAndGatedElementsIsRead(): void
    {
        $html = '<html><head>'
            . '<script type="application/json" id="hryvinskyi-cookie-consent-config" data-consent-category="necessary">'
            . '{"v":1}</script>'
            . '<script src="https://shop.example/static/version17/frontend/Vendor/theme/en_US/'
            . 'Hryvinskyi_CookieConsent/js/runtime.min.js?v=17"'
            . ' data-consent-category="necessary">'
            . '</script>'
            . '<script type="text/plain" data-consent-category="marketing"'
            . ' data-consent-src="https://tags.example.net/t.js">'
            . 'document.write("<iframe data-consent-src=x data-consent-category=marketing>")</script>'
            . '<script type="TEXT/PLAIN" data-consent-category=\'statistics\'>track()</script>'
            . '</head><body><iframe data-consent-src="https://video.example.org/e/1" data-consent-category="marketing">'
            . '</iframe><iframe src="https://maps.example.com/m"></iframe></body></html>';

        self::assertSame(
            ['runtime' => true, 'settings' => true, 'scripts' => 2, 'embeds' => 1],
            $this->pageMarkup()->read($html)
        );
    }

    public function testAnInlineRuntimeIsRecognisedBesideTheSettingsElement(): void
    {
        $html = '<script type="application/json" id="hryvinskyi-cookie-consent-config"'
            . ' data-consent-category="necessary">'
            . '{}</script><script data-consent-category="necessary">(function(){})()</script>';

        self::assertSame(
            ['runtime' => true, 'settings' => true, 'scripts' => 0, 'embeds' => 0],
            $this->pageMarkup()->read($html)
        );
    }

    public function testAPageWithoutTheRuntimeSaysSo(): void
    {
        self::assertSame(
            ['runtime' => false, 'settings' => false, 'scripts' => 0, 'embeds' => 0],
            $this->pageMarkup()->read('<html><body><script src="/app.js"></script></body></html>')
        );
    }

    private function pageMarkup(): PageMarkup
    {
        return new PageMarkup(new RuntimeFileAddress());
    }
}
