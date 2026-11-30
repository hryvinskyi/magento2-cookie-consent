<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Storefront\Fixture\PageCacheSwitch;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * A storefront page through real dispatch prints the consent UI's two templates once each at the end of its body
 * when the module is on, and none of them when it is off
 *
 * The page cache is off for these requests, so each one renders; the module's own cache is on and emptied, and both
 * are put back as they were.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class UiTemplatesPageTest extends AbstractController
{
    private const TEMPLATES = [
        'hryvinskyi.cookie.consent.ui.banner' => 'hryvinskyi-cookie-consent-banner',
        'hryvinskyi.cookie.consent.ui.trigger' => 'hryvinskyi-cookie-consent-trigger',
    ];

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $consentCache;

    /**
     * @var PageCacheSwitch
     */
    private PageCacheSwitch $pageCache;

    protected function setUp(): void
    {
        parent::setUp();
        $this->consentCache = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->pageCache = new PageCacheSwitch();
        $this->pageCache->off();
    }

    protected function tearDown(): void
    {
        $this->pageCache->restore();
        $this->consentCache->restore();
        parent::tearDown();
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithTheModuleOnThePageEndsWithBothTemplates(): void
    {
        $this->dispatch('/');

        $body = $this->body();
        $end = strrpos($body, '</body>');
        self::assertIsInt($end, 'The page renders.');
        foreach (self::TEMPLATES as $name => $id) {
            $tag = '<template id="' . $id . '">';
            self::assertSame(1, substr_count($body, $tag), $id . ' is printed once.');
            $at = strpos($body, $tag);
            self::assertIsInt($at);
            self::assertLessThan($end, $at);
            $content = (int) strrpos(substr($body, 0, $end), '</main>');
            self::assertGreaterThan($content, $at, $id . ' follows the content.');
            self::assertSame('before.body.end', $this->layout()->getParentName($name));
        }
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithTheModuleOffThePageHasNoneOfThem(): void
    {
        $this->dispatch('/');

        $body = $this->body();
        self::assertStringContainsString('</html>', $body, 'The page renders.');
        foreach (self::TEMPLATES as $name => $id) {
            self::assertStringNotContainsString($id, $body);
            self::assertFalse($this->layout()->getBlock($name));
        }
    }

    private function body(): string
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);

        return (string) $response->getBody();
    }

    private function layout(): LayoutInterface
    {
        $layout = $this->_objectManager->get(LayoutInterface::class);
        self::assertInstanceOf(LayoutInterface::class, $layout);

        return $layout;
    }
}
