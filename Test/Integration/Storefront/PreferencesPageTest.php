<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Declaration\StoreDeclaration;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Storefront\Fixture\PageCacheSwitch;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * A storefront page through real dispatch prints the cookie settings template once at the end of its body, with one
 * row per category of the store's policy in its order and the store's declaration address, when the module is on;
 * none of it when the module is off
 *
 * The page cache is off for these requests, so each one renders; the module's own cache is on and emptied, and both
 * are put back as they were. The policy and declaration readers forget what an earlier test of the run kept in
 * memory, before and after, so the page and the comparison read the store as it is now.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class PreferencesPageTest extends AbstractController
{
    private const BLOCK = 'hryvinskyi.cookie.consent.ui.preferences';
    private const TAG = '<template id="hryvinskyi-cookie-consent-preferences">';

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
        $this->forgetReadModels();
    }

    protected function tearDown(): void
    {
        $this->forgetReadModels();
        $this->pageCache->restore();
        $this->consentCache->restore();
        parent::tearDown();
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithTheModuleOnThePageEndsWithTheTemplateOfTheStoresCategories(): void
    {
        $this->dispatch('/');

        $body = $this->body();
        $end = strrpos($body, '</body>');
        self::assertIsInt($end, 'The page renders.');
        self::assertSame(1, substr_count($body, self::TAG), 'The template is printed once.');
        $at = strpos($body, self::TAG);
        self::assertIsInt($at);
        self::assertLessThan($end, $at);
        self::assertGreaterThan((int) strrpos(substr($body, 0, $end), '</main>'), $at, 'It follows the content.');
        self::assertSame('before.body.end', $this->layout()->getParentName(self::BLOCK));

        $template = substr($body, $at, (int) strpos($body, '</template>', $at) - $at);
        $storeId = (int) $this->storeManager()->getStore()->getId();
        $codes = $this->policies()->forStore($storeId)->getCodes();
        self::assertNotSame([], $codes);
        $row = '#<div class="hcc-prefs__row" data-consent-category="([^"]*)"#';
        if (preg_match_all($row, $template, $rows) === false) {
            self::fail('The rows cannot be read.');
        }
        self::assertSame($codes, $rows[1], 'One row per category of the store, in its order.');
        if (preg_match('#data-cc-declaration="([^"]*)"#', $template, $address) !== 1) {
            self::fail('The template names no declaration address.');
        }
        self::assertMatchesRegularExpression(
            '#\Ahttps?://\S+/cookie-consent/ui/declaration\z#',
            html_entity_decode($address[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'The store\'s declaration fragment, as an absolute address.'
        );
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithTheModuleOffThePageHasNoneOfIt(): void
    {
        $this->dispatch('/');

        $body = $this->body();
        self::assertStringContainsString('</html>', $body, 'The page renders.');
        self::assertStringNotContainsString('hryvinskyi-cookie-consent-preferences', $body);
        self::assertFalse($this->layout()->getBlock(self::BLOCK));
    }

    /**
     * Drops what the store's policy and declaration readers keep for the request
     *
     * @return void
     */
    private function forgetReadModels(): void
    {
        $policies = $this->_objectManager->get(StorefrontPolicy::class);
        self::assertInstanceOf(StorefrontPolicy::class, $policies);
        $policies->_resetState();
        $declaration = $this->_objectManager->get(StoreDeclaration::class);
        self::assertInstanceOf(StoreDeclaration::class, $declaration);
        $declaration->_resetState();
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

    private function policies(): StorefrontPolicyInterface
    {
        $policies = $this->_objectManager->get(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicyInterface::class, $policies);

        return $policies;
    }

    private function storeManager(): StoreManagerInterface
    {
        $storeManager = $this->_objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return $storeManager;
    }
}
