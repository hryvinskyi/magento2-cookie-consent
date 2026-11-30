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
use Hryvinskyi\CookieConsent\Api\PolicyCacheTagInterface;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Controller\Ui\Declaration;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Declaration\StoreDeclaration;
use Hryvinskyi\CookieConsent\Observer\AddActiveHandle;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Storefront\Fixture\PageCacheSwitch;
use Laminas\Http\Header\HeaderInterface;
use Magento\Framework\App\PageCache\Kernel;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\View\Element\Context as ElementContext;
use Magento\Framework\View\Element\Template\Context as TemplateContext;
use Magento\Framework\View\LayoutInterface;
use Magento\PageCache\Model\Layout\LayoutPlugin;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * The declaration fragment through a real storefront dispatch: the store's categories and trackers as plain markup,
 * every stored value printed as text, made public and tagged with the store's policy tag so the built-in page cache
 * stores it, served from there until a flush, not found where the module is off, and a fragment still when the
 * module's storefront handle is added to its layout
 *
 * The built-in page cache sends the browser no-cache headers for a page it stores and keeps the header the page
 * was rendered with as the developer-mode header X-Magento-Cache-Control; a hit is answered by another response
 * object than the one a controller test reads, so a hit is read through the page cache itself. A second dispatch in
 * one test starts from a fresh layout, as a real request does. The module's cache
 * type and the page cache are switched on and emptied for each test and put back as they were, emptied again,
 * whatever the outcome; every tracker a test saves is rolled back with its transaction and its announcement
 * flushed.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class DeclarationFragmentTest extends AbstractController
{
    private const ADDRESS = '/cookie-consent/ui/declaration';
    private const MARKUP_PATTERN = '_cc_fragment_markup';
    private const LATER_PATTERN = '_cc_fragment_later';

    /**
     * @var CacheTypeSwitch|null
     */
    private ?CacheTypeSwitch $consentCache = null;

    /**
     * @var PageCacheSwitch|null
     */
    private ?PageCacheSwitch $pageCache = null;

    /**
     * The shared objects a second dispatch replaced, to be put back when the test ends: by the name they are kept
     * under, with whether that name is a preference
     *
     * @var list<array{0: string, 1: bool, 2: object}>
     */
    private array $replaced = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->policyChange()->flush();
        $this->consentCache = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->pageCache = new PageCacheSwitch();
        $this->declarationReader()->_resetState();
    }

    protected function tearDown(): void
    {
        $this->everyStep(
            fn () => $this->policyChange()->flush(),
            fn () => $this->declarationReader()->_resetState(),
            fn () => $this->pageCache?->restore(),
            fn () => $this->consentCache?->restore(),
            fn () => $this->putBackReplaced(),
            fn () => parent::tearDown()
        );
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheFragmentIsTheDeclarationAsPublicTaggedMarkupWithEveryValueAsText(): void
    {
        $this->save(self::MARKUP_PATTERN, '<b onclick="steal()">bold</b> & more');

        $this->dispatchUncached();

        self::assertSame(200, $this->statusCode());
        $body = $this->body();
        self::assertStringContainsString('<section data-consent-category="necessary">', $body);
        self::assertStringContainsString('<section data-consent-category="marketing">', $body);
        self::assertLessThan(
            strpos($body, 'data-consent-category="marketing"'),
            strpos($body, 'data-consent-category="necessary"'),
            'The categories come in display order.'
        );
        self::assertStringContainsString('form_key', $body);
        self::assertStringContainsString('<th scope="col">Kind</th>', $body, 'The storage column is the kind.');
        self::assertStringNotContainsString('<th scope="col">Storage</th>', $body);
        self::assertStringContainsString(
            '&lt;b onclick=&quot;steal()&quot;&gt;bold&lt;/b&gt; &amp; more',
            $body,
            'Stored markup is printed as text.'
        );
        self::assertStringNotContainsString('<b onclick', $body);
        self::assertStringNotContainsString(' id="', $body);
        self::assertStringNotContainsString(' style="', $body);
        self::assertSame('MISS', $this->header('X-Magento-Cache-Debug'), 'The built-in page cache took the page.');
        self::assertStringContainsString(
            'public',
            (string) $this->header('X-Magento-Cache-Control'),
            'The fragment was rendered with the public cache headers.'
        );
        self::assertStringContainsString($this->storeTag(), (string) $this->header('X-Magento-Tags'));
        self::assertSame($body, $this->cachedBody(), 'The page cache stored the fragment.');
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheFragmentStaysAFragmentWithTheModulesStorefrontHandleAdded(): void
    {
        $this->dispatchUncached();

        $layout = $this->_objectManager->get(LayoutInterface::class);
        self::assertInstanceOf(LayoutInterface::class, $layout);
        $handles = $layout->getUpdate()->getHandles();
        self::assertContains(AddActiveHandle::HANDLE, $handles, 'The storefront handle was added to the layout.');
        self::assertContains(Declaration::HANDLE, $handles);
        self::assertNotContains('default', $handles);
        self::assertNotFalse($layout->getBlock('hryvinskyi.cookie.consent.declaration'));
        self::assertFalse($layout->getBlock('hryvinskyi.cookie.consent.head.runtime'), 'No block of the handle.');
        $body = $this->body();
        self::assertStringStartsWith('<section ', ltrim($body));
        self::assertStringNotContainsString('<html', $body, 'No page chrome is printed.');
        self::assertStringNotContainsString('<head', $body);
        self::assertStringNotContainsString('<body', $body);
        self::assertStringNotContainsString('<script', $body);
        self::assertStringNotContainsString('hryvinskyi-cookie-consent-config', $body);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testThePageCacheServesTheFragmentUntilAFlushRebuildsIt(): void
    {
        $this->dispatchUncached();
        $first = $this->body();
        self::assertStringNotContainsString(self::LATER_PATTERN, $first);
        self::assertSame($first, $this->cachedBody(), 'A second request is served by the page cache.');

        $this->save(self::LATER_PATTERN, 'Added later');
        self::assertFalse($this->kernel()->load(), 'The flush removed the cached fragment.');
        self::assertStringContainsString(
            self::LATER_PATTERN,
            $this->patterns($this->declarationReader()->forStore($this->defaultStoreId())),
            'The flush reached the read model.'
        );

        $this->nextRequest();
        $this->dispatchUncached();
        self::assertSame('MISS', $this->header('X-Magento-Cache-Debug'));
        $rebuilt = $this->body();
        self::assertStringContainsString(self::LATER_PATTERN, $rebuilt);
        self::assertSame($rebuilt, $this->cachedBody(), 'The rebuilt fragment is stored again.');
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithTheModuleOffTheFragmentIsNotFoundAndNotCached(): void
    {
        $this->dispatchUncached();

        self::assertSame(404, $this->statusCode());
        self::assertSame('', $this->body());
        self::assertSame('no-store', $this->header('Cache-Control'));
        self::assertFalse($this->kernel()->load(), 'The page cache keeps no "not found".');
    }

    /**
     * Save a tracker of the marketing category and flush the change it announced
     *
     * @param string $pattern
     * @param string $purpose
     * @return void
     */
    private function save(string $pattern, string $purpose): void
    {
        $factory = $this->_objectManager->get(TrackerFactoryInterface::class);
        self::assertInstanceOf(TrackerFactoryInterface::class, $factory);
        $repository = $this->_objectManager->get(TrackerRepositoryInterface::class);
        self::assertInstanceOf(TrackerRepositoryInterface::class, $repository);
        $repository->save(
            $factory->manual($pattern, StorageKind::Cookie, 'marketing', 'Ads', 'https://ads.example', $purpose)
        );
        $this->policyChange()->flush();
        $this->declarationReader()->_resetState();
    }

    /**
     * The body the built-in page cache answers the current request with
     *
     * @return string
     */
    private function cachedBody(): string
    {
        $hit = $this->kernel()->load();
        self::assertInstanceOf(HttpResponse::class, $hit, 'The fragment is served from the built-in page cache.');

        return (string) $hit->getBody();
    }

    /**
     * Run every step, each whatever the one before it did, and rethrow the first failure once all have run
     *
     * @param callable ...$steps
     * @return void
     */
    private function everyStep(callable ...$steps): void
    {
        $failure = null;
        foreach ($steps as $step) {
            try {
                $step();
            } catch (\Throwable $e) {
                $failure ??= $e;
            }
        }
        if ($failure !== null) {
            throw $failure;
        }
    }

    /**
     * Forget the request, the response and the layout of the previous dispatch
     *
     * A layout result renders into the shared layout, which keeps the output of every element it rendered: a
     * second dispatch in one process would print the first one's fragment again. A real request builds its own
     * layout, so the test drops the shared one, the contexts that hand it out, and the page cache's layout plugin,
     * which holds the response it was built with. The replaced objects are put back when the test ends, so the
     * tests that run after this one in the process see the objects they would have seen without it.
     *
     * @return void
     */
    private function nextRequest(): void
    {
        $this->resetRequest();
        $shared = [
            [LayoutInterface::class, true],
            [TemplateContext::class, false],
            [ElementContext::class, false],
            [LayoutPlugin::class, false],
        ];
        $first = $this->replaced === [];
        foreach ($shared as [$type, $forPreference]) {
            if ($first) {
                $instance = $this->_objectManager->get($type);
                self::assertIsObject($instance);
                $this->replaced[] = [$type, $forPreference, $instance];
            }
            $this->_objectManager->removeSharedInstance($type, $forPreference);
        }
        $this->_objectManager->removeSharedInstance(ResponseInterface::class);
        $response = $this->_objectManager->get(ResponseInterface::class);
        self::assertInstanceOf(ResponseInterface::class, $response);
        $this->_response = $response;
    }

    /**
     * The patterns of every tracker a declaration holds, one per line
     *
     * @param DeclarationDataInterface $declaration
     * @return string
     */
    private function patterns(DeclarationDataInterface $declaration): string
    {
        $patterns = [];
        foreach ($declaration->getCategories() as $category) {
            foreach ($category->getTrackers() as $tracker) {
                $patterns[] = $tracker->getPattern();
            }
        }

        return implode("\n", $patterns);
    }

    private function defaultStoreId(): int
    {
        $storeManager = $this->_objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getDefaultStoreView()?->getId();
    }

    /**
     * Dispatch the fragment's address, after making sure the page cache has nothing to answer it with
     *
     * In a controller test the page cache's key does not follow the dispatched address, so any page stored for the
     * sandbox answers it, and a page answered from the cache never reaches the response the test reads. Each test
     * empties the page cache first; this states that the emptying took, so a page left by another process fails
     * here and not as a puzzling body.
     *
     * @return void
     */
    private function dispatchUncached(): void
    {
        self::assertFalse(
            $this->kernel()->load(),
            'The page cache already answers the request; it was not emptied before the dispatch.'
        );
        $this->dispatch(self::ADDRESS);
    }

    /**
     * Put back the shared objects a second dispatch replaced
     *
     * @return void
     */
    private function putBackReplaced(): void
    {
        foreach ($this->replaced as [$type, $forPreference, $instance]) {
            $this->_objectManager->removeSharedInstance($type, $forPreference);
            $this->_objectManager->addSharedInstance($instance, $type, $forPreference);
        }
        $this->replaced = [];
    }

    private function kernel(): Kernel
    {
        $kernel = $this->_objectManager->get(Kernel::class);
        self::assertInstanceOf(Kernel::class, $kernel);

        return $kernel;
    }

    private function statusCode(): int
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);

        return $response->getStatusCode();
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

    private function declarationReader(): StoreDeclaration
    {
        $reader = $this->_objectManager->get(DeclarationInterface::class);
        self::assertInstanceOf(StoreDeclaration::class, $reader);

        return $reader;
    }

    private function policyChange(): PolicyChangeInterface
    {
        $change = $this->_objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);

        return $change;
    }
}
