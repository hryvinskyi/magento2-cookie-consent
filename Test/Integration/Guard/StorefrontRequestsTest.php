<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Guard;

use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\GuardSettings;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Guard\Fixture\CookieWritingObserver;
use Hryvinskyi\CookieConsent\Test\Integration\Guard\Fixture\CountingGuard;
use Hryvinskyi\CookieConsent\Test\Integration\Guard\Fixture\GuardScene;
use Hryvinskyi\CookieConsent\Test\Integration\Guard\Fixture\SentResponseRecorder;
use Laminas\Http\Header\HeaderInterface;
use Magento\Framework\App\PageCache\Kernel;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\App\ResponseInterface;
use Magento\PageCache\Model\Cache\Type as PageCacheType;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * The store still works under the strict guard with everything refused: real storefront requests, dispatched through
 * the storefront's front controller, write the cookies the store needs and the session's own, and what nobody
 * declared is held back
 *
 * Store code that writes a cookie no tracker declares is an observer planted for the test on the event every
 * action dispatch raises; it is disabled and removed afterwards. The page requests render a whole page, so they
 * need every module that builds the page's head. The module's cache type, and for the cached page the full-page
 * cache, are switched on and emptied for each test and put back emptied; the readers that keep a request's answers
 * are reset between requests, as a new request starts them; the request's cookies are put back as they were.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class StorefrontRequestsTest extends AbstractController
{
    /**
     * @var GuardScene
     */
    private GuardScene $scene;

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $cacheType;

    /**
     * The full-page cache, when a test switched it on
     *
     * @var CacheTypeSwitch|null
     */
    private ?CacheTypeSwitch $pageCache = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cacheType = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->scene = new GuardScene();
        $this->scene->newRequest();
    }

    protected function tearDown(): void
    {
        CookieWritingObserver::uproot();
        SentResponseRecorder::uproot();
        CountingGuard::uproot();
        $this->scene->restoreCookies();
        $this->scene->newRequest();
        $this->pageCache?->restore();
        $this->cacheType->restore();
        parent::tearDown();
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GuardSettings::XML_PATH_MODE, 'strict', ScopeInterface::SCOPE_STORE, 'default')]
    public function testACustomerDataSectionLoadWritesWhatTheStoreNeedsAndHoldsBackTheUndeclared(): void
    {
        $this->scene->refuseEverything();
        $session = $this->scene->sessionName();
        $undeclared = GuardScene::PREFIX . 'section_load';
        CookieWritingObserver::plant([$undeclared, 'form_key', $session]);

        $this->dispatch('/customer/section/load/?sections=messages');

        self::assertSame(200, $this->response()->getHttpResponseCode());
        self::assertTrue($this->scene->written('form_key'), 'The form key cookie is written.');
        self::assertTrue($this->scene->written($session), 'The session cookie is written.');
        self::assertFalse($this->scene->written($undeclared), 'The undeclared cookie is held back.');
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GuardSettings::XML_PATH_MODE, 'strict', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAnAddToCartWithAnExpiredFormKeyWritesThePlatformsOwnCookies(): void
    {
        $this->scene->refuseEverything();
        unset($_COOKIE['private_content_version'], $_COOKIE['mage-messages']);
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setPostValue(['form_key' => 'guard-test-not-the-sessions-key', 'product' => '0']);

        $this->dispatch('/checkout/cart/add/');

        self::assertSame(302, $this->response()->getHttpResponseCode());
        self::assertArrayHasKey('private_content_version', $_COOKIE, 'A POST renews the private content version.');
        self::assertArrayHasKey('mage-messages', $_COOKIE, 'The expired-session message reaches its cookie.');
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GuardSettings::XML_PATH_MODE, 'strict', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAPageViewWritesWhatTheStoreNeedsAndHoldsBackTheUndeclared(): void
    {
        $this->scene->refuseEverything();
        $undeclared = GuardScene::PREFIX . 'page_view';
        CookieWritingObserver::plant([$undeclared, 'form_key']);

        $this->dispatch('/');

        self::assertSame(200, $this->response()->getHttpResponseCode());
        self::assertTrue($this->scene->written('form_key'));
        self::assertFalse($this->scene->written($undeclared));
    }

    /**
     * The built-in page cache answers a GET from its stored page before the action runs, and nothing on that path
     * writes a public cookie, so the guard is not asked at all
     *
     * The page is first rendered and stored, a request that does ask the guard: the form key cookie the request
     * carries is written again before the action runs. The second request is then answered by the stored page,
     * and the guard is asked nothing.
     */
    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GuardSettings::XML_PATH_MODE, 'strict', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAPageTheBuiltInPageCacheAnswersNeverAsksTheGuard(): void
    {
        $this->pageCache = new CacheTypeSwitch(PageCacheType::TYPE_IDENTIFIER);
        $this->scene->refuseEverything();
        $_COOKIE['form_key'] = 'guardtestformkey';
        $guard = CountingGuard::plant();
        $recorder = SentResponseRecorder::plant();

        $this->dispatch('/');
        self::assertSame(200, $this->response()->getHttpResponseCode(), 'The page is rendered.');
        self::assertSame('MISS', $this->cacheVerdict($recorder->sent()), 'The page is stored.');
        self::assertGreaterThan(0, $guard->decisions(), 'The rendering request asks the planted guard.');

        $this->nextRequest();
        $stored = $this->kernel()->load();
        self::assertInstanceOf(HttpResponse::class, $stored, 'The page cache holds the page before the next view.');
        $guard->clear();

        $this->dispatch('/');

        $sent = $recorder->sent();
        self::assertSame('HIT', $this->cacheVerdict($sent), 'The page cache answers the view.');
        self::assertSame($stored->getBody(), $sent->getBody(), 'The view is answered with the stored page.');
        self::assertSame(0, $guard->decisions(), 'A page the built-in page cache answers never asks the guard.');
    }

    /**
     * Start the next view of the home page as a new request
     *
     * @return void
     */
    private function nextRequest(): void
    {
        $this->scene->newRequest();
        $this->resetRequest();
        $this->_objectManager->removeSharedInstance(ResponseInterface::class);
        $response = $this->_objectManager->get(ResponseInterface::class);
        self::assertInstanceOf(ResponseInterface::class, $response);
        $this->_response = $response;
    }

    /**
     * What the built-in page cache says it did with a response, HIT or MISS, as it says it in developer mode
     *
     * @param HttpResponse $response
     * @return string|null
     */
    private function cacheVerdict(HttpResponse $response): ?string
    {
        $header = $response->getHeader('X-Magento-Cache-Debug');

        return $header instanceof HeaderInterface ? $header->getFieldValue() : null;
    }

    private function kernel(): Kernel
    {
        return GuardScene::service(Kernel::class);
    }

    private function response(): HttpResponse
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);

        return $response;
    }
}
