<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\TestModeSettings;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\Request\TestModeRequestInterface;
use Hryvinskyi\CookieConsent\Plugin\TestModeContext;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Storefront\Fixture\PageCacheSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Storefront\Fixture\RuntimeFileElement;
use Hryvinskyi\CookieConsent\ViewModel\Head\RuntimeRegistrar;
use Hryvinskyi\HeadTagManager\Api\HeadTagManagerInterface;
use Laminas\Http\Header\HeaderInterface;
use Laminas\Http\Request as LaminasRequest;
use Laminas\Stdlib\Parameters;
use Laminas\Uri\Http as HttpUri;
use Magento\Framework\App\Http\Context as HttpContext;
use Magento\Framework\App\PageCache\Kernel;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * Test mode through real storefront dispatch and the built-in page cache, on a store where the banner is off
 *
 * An ordinary request prints nothing of the module. The page with `?consent_test=1` prints the runtime element, which
 * loads the same static runtime file a live store's page loads, and a settings document whose consent cookie is the
 * test variant; as the response is sent, the marker cookie and the test request's vary cookie are set. A request that
 * carries both is built and stored as the test page, and a request without them is still served the ordinary page the
 * cache stored first. With test mode off the parameter changes nothing and sets no cookie.
 *
 * A layout keeps what it rendered for as long as it lives, and a controller test keeps one layout across the
 * dispatches of a test, so no test dispatches the same page twice with the same layout handles: the entering
 * request is a test of its own, and the following request carries the cookies the entering one sets.
 *
 * The test framework's cookie manager writes a cookie straight into the request's cookies, so what a response sets
 * is what the next request carries. A page the built-in cache serves does not reach the response a controller test
 * reads, so a hit is read from the page cache itself. The page cache keys a page by the request's address, which a
 * controller test does not derive from the path it dispatches, so each request is given its address as well.
 * Between two requests of one test the response, the head tag manager, the request's query and address and the page
 * cache's context are emptied, as a new request would find them; the cookies are left, as a browser keeps them.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class TestModePageTest extends AbstractController
{
    private const STORE = 'default';
    private const MARKER = VisitorConsentInterface::COOKIE_NAME . '_test_mode';
    private const TEST_COOKIE = VisitorConsentInterface::COOKIE_NAME . '_test';
    private const VARY = HttpResponse::COOKIE_VARY_STRING;

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $consentCache;

    /**
     * @var PageCacheSwitch
     */
    private PageCacheSwitch $pageCache;

    /**
     * The request's address before the test gave it one; null when it had none
     *
     * @var string|null
     */
    private ?string $originalUri = null;

    protected function setUp(): void
    {
        parent::setUp();
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $uri = $this->uriProperty()->getValue($request);
        $this->originalUri = $uri instanceof HttpUri ? $uri->toString() : (is_string($uri) ? $uri : null);
        $this->consentCache = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->pageCache = new PageCacheSwitch();
        $this->forgetCookies();
        $this->nextRequest();
    }

    protected function tearDown(): void
    {
        try {
            $this->forgetCookies();
            $this->nextRequest();
            $request = $this->getRequest();
            self::assertInstanceOf(HttpRequest::class, $request);
            if ($this->originalUri === null) {
                $this->uriProperty()->setValue($request, null);
            } else {
                $request->setUri($this->originalUri);
            }
            $this->pageCache->restore();
            $this->consentCache->restore();
        } finally {
            parent::tearDown();
        }
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '1')]
    public function testEnteringPrintsTheTestPageAndSetsTheMarkerAndTheTestVaryCookie(): void
    {
        $this->open('/?' . TestModeRequestInterface::PARAM . '=' . TestModeRequestInterface::ENTER);
        self::assertSame('MISS', $this->header('X-Magento-Cache-Debug'), 'The address with the parameter is new.');
        $this->assertTestPage($this->body());
        $this->sendResponse();

        self::assertSame(TestModeRequestInterface::MARKER_VALUE, $_COOKIE[self::MARKER] ?? null, 'The marker is set.');
        self::assertSame($this->testVary(), $_COOKIE[self::VARY] ?? null, 'The test request\'s vary cookie is set.');
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '1')]
    public function testARequestWithTheMarkerGetsTheTestPageAndOneWithoutKeepsTheOrdinaryPage(): void
    {
        $this->open('/');
        self::assertSame('MISS', $this->header('X-Magento-Cache-Debug'));
        self::assertStringNotContainsString(RuntimeRegistrar::SETTINGS_ELEMENT_ID, $this->body());
        self::assertSame([], RuntimeFileElement::sources($this->body()), 'An ordinary page holds no runtime element.');

        $this->nextRequest();
        $_COOKIE[self::MARKER] = TestModeRequestInterface::MARKER_VALUE;
        $_COOKIE[self::VARY] = $this->testVary();
        $this->open('/');
        self::assertSame('MISS', $this->header('X-Magento-Cache-Debug'), 'The test page is built apart.');
        $this->assertTestPage($this->body());
        $served = $this->storedPage();
        self::assertInstanceOf(HttpResponse::class, $served, 'The test page is stored and served from the cache.');
        $this->assertTestPage((string) $served->getBody());

        $this->forgetCookies();
        $this->nextRequest();
        $ordinary = $this->storedPage();
        self::assertInstanceOf(HttpResponse::class, $ordinary, 'The ordinary page is still served from the cache.');
        self::assertStringNotContainsString(RuntimeRegistrar::SETTINGS_ELEMENT_ID, (string) $ordinary->getBody());
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '1')]
    public function testLeavingRemovesTheMarkerAndServesTheOrdinaryPage(): void
    {
        $_COOKIE[self::MARKER] = TestModeRequestInterface::MARKER_VALUE;

        $this->open('/?' . TestModeRequestInterface::PARAM . '=' . TestModeRequestInterface::LEAVE);
        self::assertStringNotContainsString(RuntimeRegistrar::SETTINGS_ELEMENT_ID, $this->body());
        $this->sendResponse();

        self::assertArrayNotHasKey(self::MARKER, $_COOKIE, 'The marker is removed.');
        self::assertArrayNotHasKey(
            TestModeContext::CONTEXT_KEY,
            $this->httpContext()->getData(),
            'The page is cached as the ordinary one.'
        );
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '0')]
    public function testWithTestModeOffTheParameterChangesNothingAndSetsNoCookie(): void
    {
        $this->open('/?' . TestModeRequestInterface::PARAM . '=' . TestModeRequestInterface::ENTER);
        self::assertStringNotContainsString(RuntimeRegistrar::SETTINGS_ELEMENT_ID, $this->body());
        $this->sendResponse();

        self::assertArrayNotHasKey(self::MARKER, $_COOKIE, 'No marker is set.');
        self::assertArrayNotHasKey(self::VARY, $_COOKIE, 'The page varies on nothing.');
        self::assertFalse($this->httpContext()->getValue(TestModeContext::CONTEXT_KEY));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '0')]
    public function testWithTestModeOffAMarkerTheBrowserStillHoldsCountsForNothing(): void
    {
        $_COOKIE[self::MARKER] = TestModeRequestInterface::MARKER_VALUE;

        $this->open('/');

        self::assertStringNotContainsString(RuntimeRegistrar::SETTINGS_ELEMENT_ID, $this->body());
        self::assertArrayNotHasKey(TestModeContext::CONTEXT_KEY, $this->httpContext()->getData());
    }

    /**
     * The page holds the runtime element addressed to the static runtime file a live store's page loads, with no
     * test marker in the address, and a settings document that says it is a test request and whose consent cookie
     * is the test variant
     *
     * @param string $body
     * @return void
     */
    private function assertTestPage(string $body): void
    {
        $settings = $this->settingsOf($body);
        self::assertTrue($settings['test'] ?? null, 'The document says the page view is a test request.');
        $cookie = $settings['cookie'] ?? null;
        self::assertIsArray($cookie);
        self::assertSame(self::TEST_COOKIE, $cookie['name'] ?? null, 'The test request\'s own consent cookie.');
        self::assertSame(
            [RuntimeFileElement::assetAddress() . '?v=' . rawurlencode(RuntimeFileElement::staticVersion())],
            RuntimeFileElement::sources($body),
            'The runtime element loads the live store\'s static file.'
        );
        self::assertStringNotContainsString(TestModeRequestInterface::PARAM, RuntimeFileElement::sources($body)[0]);
    }

    /**
     * The settings document the page prints, decoded
     *
     * @param string $body
     * @return array<mixed>
     */
    private function settingsOf(string $body): array
    {
        $pattern = '#<script[^>]* id="' . RuntimeRegistrar::SETTINGS_ELEMENT_ID . '"[^>]*>(.*?)</script>#s';
        if (preg_match($pattern, $body, $match) !== 1) {
            self::fail('The settings document is printed.');
        }
        $settings = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($settings);

        return $settings;
    }

    /**
     * The request's own address, which the platform's request offers no way to put back once it was set
     *
     * @return \ReflectionProperty
     */
    private function uriProperty(): \ReflectionProperty
    {
        return new \ReflectionProperty(LaminasRequest::class, 'uri');
    }

    /**
     * Dispatch the path, with the request's address set to it as a browser's would be
     *
     * @param string $path
     * @return void
     */
    private function open(string $path): void
    {
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setUri('http://localhost' . $path);
        $this->dispatch($path);
    }

    /**
     * Send the response as the application would: the plugins on sending run, the body is not printed
     *
     * @return void
     */
    private function sendResponse(): void
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);
        $response->sendResponse();
    }

    /**
     * Empty what one request leaves behind for the next: the response, the head elements, the query, the page
     * cache's context and the memo of the store's policy
     *
     * @return void
     */
    private function nextRequest(): void
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);
        $response->clearHeaders();
        $response->clearBody();
        $response->setHttpResponseCode(200);
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setQuery(new Parameters([]));
        $this->headTagManager()->clear();
        $this->httpContext()->_resetState();
        $policy = $this->_objectManager->get(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicy::class, $policy);
        $policy->_resetState();
    }

    /**
     * The vary string of a guest's test request: what the page cache keys the test page by
     *
     * @return string
     */
    private function testVary(): string
    {
        $context = $this->_objectManager->create(HttpContext::class);
        self::assertInstanceOf(HttpContext::class, $context);
        $context->setValue(TestModeContext::CONTEXT_KEY, true, false);
        $vary = $context->getVaryString();
        self::assertIsString($vary);

        return $vary;
    }

    /**
     * Remove the cookies a test request set or a test planted
     *
     * @return void
     */
    private function forgetCookies(): void
    {
        unset($_COOKIE[self::MARKER], $_COOKIE[self::VARY], $_COOKIE[self::TEST_COOKIE]);
    }

    /**
     * The page the built-in page cache holds for this request, as it would serve it; false when it holds none
     *
     * @return HttpResponse|false
     */
    private function storedPage(): HttpResponse|false
    {
        $kernel = $this->_objectManager->get(Kernel::class);
        self::assertInstanceOf(Kernel::class, $kernel);
        $stored = $kernel->load();

        return $stored instanceof HttpResponse ? $stored : false;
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

    private function httpContext(): HttpContext
    {
        $context = $this->_objectManager->get(HttpContext::class);
        self::assertInstanceOf(HttpContext::class, $context);

        return $context;
    }

    private function headTagManager(): HeadTagManagerInterface
    {
        $manager = $this->_objectManager->get(HeadTagManagerInterface::class);
        self::assertInstanceOf(HeadTagManagerInterface::class, $manager);

        return $manager;
    }
}
