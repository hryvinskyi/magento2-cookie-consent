<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\CookieConsent\Api\PolicyCacheTagInterface;
use Hryvinskyi\CookieConsent\Api\RuntimeScriptInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\DeliverySettings;
use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAssembler;
use Hryvinskyi\CookieConsent\Observer\AddActiveHandle;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Storefront\Fixture\PageCacheSwitch;
use Hryvinskyi\HeadTagManager\Api\HeadTagManagerInterface;
use Laminas\Http\Header\HeaderInterface;
use Magento\Framework\App\Http as HttpApplication;
use Magento\Framework\App\PageCache\Kernel;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * A storefront page through real dispatch prints the settings document and then the runtime in the head, before
 * an element registered at the head manager's default order, in place of the platform's cookie notice
 *
 * The module's cache type and the full-page cache are switched on and emptied for each test and put back as they
 * were, emptied again. A page the built-in cache serves does not reach the response a controller test reads, so the
 * cached page is read from the page cache itself, as the cache serves it. The delivery setting is read at store scope,
 * and a fixture value at website scope does not reach the store's already merged settings here, so a test that
 * needs the inline runtime sets it on the store view.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class RuntimeHeadTest extends AbstractController
{
    private const SETTINGS = '<script type="application/json" id="hryvinskyi-cookie-consent-config"';
    private const FIXTURE_SCRIPT = 'window.fixtureAtTheDefaultOrder=1;';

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
        $this->assembler()->_resetState();
        $this->headTagManager()->clear();
    }

    protected function tearDown(): void
    {
        $this->headTagManager()->clear();
        $this->assembler()->_resetState();
        $this->pageCache->restore();
        $this->consentCache->restore();
        parent::tearDown();
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(DeliverySettings::XML_PATH_DELIVERY, 'inline', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config('web/cookie/cookie_restriction', '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheSettingsAndTheRuntimeComeFirstInTheHeadInPlaceOfTheNativeNotice(): void
    {
        $this->headTagManager()->addInlineScript(self::FIXTURE_SCRIPT, [], 'fixture_default_order');

        $this->dispatch('/');

        $head = $this->head($this->body());
        $settings = strpos($head, self::SETTINGS);
        $runtime = strpos($head, $this->runtimeScript());
        $fixture = strpos($head, self::FIXTURE_SCRIPT);
        self::assertIsInt($settings, 'The settings element is in the head.');
        self::assertIsInt($runtime, 'The runtime is printed inline in the head.');
        self::assertIsInt($fixture, 'The fixture element is in the head.');
        self::assertLessThan($runtime, $settings);
        self::assertLessThan($fixture, $runtime);
        self::assertMatchesRegularExpression(
            '#<script[^>]*data-consent-category="necessary"[^>]*id="hryvinskyi-cookie-consent-config"'
            . '|<script[^>]*id="hryvinskyi-cookie-consent-config"[^>]*data-consent-category="necessary"#',
            $head
        );

        $document = $this->settingsOf($head);
        self::assertFalse($document['log'] ?? null, 'The console log is off by default.');
        self::assertFalse($document['test'] ?? null, 'An ordinary page view is no test request.');
        self::assertIsArray($document['ui'] ?? null);
        self::assertSame('float', $document['ui']['trigger'] ?? null);
        self::assertIsArray($document['ui']['modules'] ?? null);
        self::assertIsString($document['ui']['modules']['trigger'] ?? null);
        self::assertStringContainsString(
            '/Hryvinskyi_CookieConsent/js/ui/trigger',
            $document['ui']['modules']['trigger']
        );

        $layout = $this->_objectManager->get(LayoutInterface::class);
        self::assertInstanceOf(LayoutInterface::class, $layout);
        self::assertFalse($layout->getBlock('cookie_notices'), 'The native notice is removed.');
        self::assertNotFalse($layout->getBlock('cookie_config'), 'The platform\'s cookie settings stay.');
        self::assertStringContainsString($this->storeTag(), (string) $this->header('X-Magento-Tags'));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(DeliverySettings::XML_PATH_DELIVERY, 'inline', ScopeInterface::SCOPE_STORE, 'default')]
    public function testABuiltInPageCacheHitCarriesBothElements(): void
    {
        $this->dispatch('/');
        self::assertSame('MISS', $this->header('X-Magento-Cache-Debug'));
        $first = $this->head($this->body());

        $kernel = $this->_objectManager->get(Kernel::class);
        self::assertInstanceOf(Kernel::class, $kernel);
        $hit = $kernel->load();

        self::assertInstanceOf(HttpResponse::class, $hit, 'The page is served from the built-in page cache.');
        $second = $this->head((string) $hit->getBody());
        self::assertStringContainsString(self::SETTINGS, $second);
        self::assertStringContainsString($this->runtimeScript(), $second);
        self::assertSame($first, $second);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config('web/cookie/cookie_restriction', '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithTheModuleOffThePageIsUntouchedAndNothingBehindTheObserverIsBuilt(): void
    {
        foreach ([StorefrontPolicy::class, RuntimeAssembler::class, AddActiveHandle::class] as $class) {
            $this->_objectManager->removeSharedInstance($class);
        }

        $this->dispatch('/');

        $body = $this->body();
        self::assertStringContainsString('</html>', $body, 'The page renders.');
        self::assertStringNotContainsString('hryvinskyi-cookie-consent-config', $body);
        self::assertStringNotContainsString("parts['config']", $body);
        $layout = $this->_objectManager->get(LayoutInterface::class);
        self::assertInstanceOf(LayoutInterface::class, $layout);
        self::assertNotFalse($layout->getBlock('cookie_notices'), 'The native notice stays.');
        self::assertFalse($layout->getBlock('hryvinskyi.cookie.consent.head.runtime'));
        $built = $this->sharedInstances();
        self::assertArrayHasKey(AddActiveHandle::class, $built, 'The observer ran on the page.');
        self::assertArrayNotHasKey(StorefrontPolicy::class, $built, 'The policy reader was not built.');
        self::assertArrayNotHasKey(RuntimeAssembler::class, $built, 'The runtime was not built.');
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testExternalDeliveryIsTheDefaultAndItsAddressAnswersTheSameScript(): void
    {
        $this->dispatch('/');

        $head = $this->head($this->body());
        self::assertStringContainsString(self::SETTINGS, $head);
        self::assertStringNotContainsString($this->runtimeScript(), $head);
        $address = '#<script[^>]*src="([^"]*/cookie-consent/runtime/script/v/[^"]+/h/[0-9a-f]{16})"#';
        if (preg_match($address, $head, $found) !== 1) {
            self::fail('The head names no external runtime script.');
        }
        $path = (string) parse_url(html_entity_decode($found[1]), PHP_URL_PATH);

        // The script's answer is never stored by the page cache, and the page cache's objects in this process still
        // hold the first request, so the second one is served with the page cache off.
        $this->pageCache->off();
        $this->nextRequest();
        $this->dispatch($path);

        self::assertSame($this->runtimeScript(), $this->body());
        $directives = array_map('trim', explode(',', (string) $this->header('Cache-Control')));
        sort($directives);
        self::assertSame(['immutable', 'max-age=31536000', 'public'], $directives);
        self::assertStringStartsWith('application/javascript', (string) $this->header('Content-Type'));
    }

    /**
     * Forget the request and the response of the previous dispatch
     *
     * The container keeps shared objects under the class its preference names, so the request and the response are
     * forgotten through their preferences; the shared application object keeps the request and the response it was
     * built with, so it goes too.
     *
     * @return void
     */
    private function nextRequest(): void
    {
        $this->resetRequest();
        $this->_objectManager->removeSharedInstance(RequestInterface::class, true);
        $this->_objectManager->removeSharedInstance(HttpApplication::class);
        $this->_objectManager->removeSharedInstance(ResponseInterface::class, true);
        $response = $this->_objectManager->get(ResponseInterface::class);
        self::assertInstanceOf(ResponseInterface::class, $response);
        $this->_response = $response;
    }

    /**
     * The objects the container has built and keeps, by class
     *
     * @return array<array-key, mixed>
     */
    private function sharedInstances(): array
    {
        $property = new \ReflectionProperty(\Magento\Framework\ObjectManager\ObjectManager::class, '_sharedInstances');
        $shared = $property->getValue($this->_objectManager);
        self::assertIsArray($shared);

        return $shared;
    }

    /**
     * The settings document a head prints, decoded
     *
     * @param string $head
     * @return array<mixed>
     */
    private function settingsOf(string $head): array
    {
        if (preg_match('#<script[^>]* id="hryvinskyi-cookie-consent-config"[^>]*>(.*?)</script>#s', $head, $match)
            !== 1
        ) {
            self::fail('The settings document is printed.');
        }
        $settings = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($settings);

        return $settings;
    }

    private function runtimeScript(): string
    {
        $script = $this->assembler()->forStore($this->defaultStoreId());
        self::assertNotSame('', $script);

        return $script;
    }

    /**
     * The head of a page
     *
     * @param string $body
     * @return string
     */
    private function head(string $body): string
    {
        if (preg_match('#<head[^>]*>(.*)</head>#s', $body, $match) !== 1) {
            self::fail('The page has no head.');
        }

        return $match[1];
    }

    private function body(): string
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);

        return (string) $response->getBody();
    }

    private function header(string $name): ?string
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);
        $header = $response->getHeader($name);

        return $header instanceof HeaderInterface ? $header->getFieldValue() : null;
    }

    private function storeTag(): string
    {
        $tag = $this->_objectManager->get(PolicyCacheTagInterface::class);
        self::assertInstanceOf(PolicyCacheTagInterface::class, $tag);

        return $tag->forStore($this->defaultStoreId());
    }

    private function assembler(): RuntimeAssembler
    {
        $assembler = $this->_objectManager->get(RuntimeScriptInterface::class);
        self::assertInstanceOf(RuntimeAssembler::class, $assembler);

        return $assembler;
    }

    private function headTagManager(): HeadTagManagerInterface
    {
        $manager = $this->_objectManager->get(HeadTagManagerInterface::class);
        self::assertInstanceOf(HeadTagManagerInterface::class, $manager);

        return $manager;
    }

    private function defaultStoreId(): int
    {
        $storeManager = $this->_objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getDefaultStoreView()?->getId();
    }
}
