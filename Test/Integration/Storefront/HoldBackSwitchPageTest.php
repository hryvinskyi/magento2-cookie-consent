<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\GateSettings;
use Hryvinskyi\CookieConsent\Model\Gate\StoreBasePathInterface;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\Rule\StoreRuleSet;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Storefront\Fixture\PageCacheSwitch;
use Hryvinskyi\HeadTagManager\Api\HeadTagManagerInterface;
use Laminas\Http\Header\HeaderInterface;
use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Cms\Model\Page;
use Magento\Framework\App\PageCache\Kernel;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * Storefront pages through real dispatch, with a stored rule for a script address: the page is gated normally, left
 * as rendered when the store does not hold scripts back, left as rendered on one of the store's never-block pages
 * and gated on a page whose path only starts like one. Markup the page held back by hand stays held back in every
 * case, and the built-in page cache serves each variant exactly as it was rendered.
 *
 * The pages are two content pages the test saves, so their addresses are their identifiers; the store's links are
 * rewritten, so its base path is the host's root and the never-block line is the page's own path. The module's cache
 * type and the full-page cache are switched on and emptied for each test and put back as they were, emptied again;
 * the pages and the rule go back with the transaction.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class HoldBackSwitchPageTest extends AbstractController
{
    private const TRACKER = '<script src="https://tracker.example/t.js" data-fixture="tracker"></script>';
    private const BY_HAND = '<script type="text/plain" data-consent-category="marketing"'
        . ' src="https://by-hand.example/b.js" data-fixture="by-hand"></script>';
    private const PAGE = 'fixture-never-block';
    private const SIBLING = 'fixture-never-blockx';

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
        $this->forgetBaseAddresses();
        $this->resetShared();
        $this->headTagManager()->clear();
    }

    protected function tearDown(): void
    {
        $this->everyStep(
            fn () => $this->policyChange()->flush(),
            fn () => $this->headTagManager()->clear(),
            fn () => $this->resetShared(),
            fn () => $this->forgetBaseAddresses(),
            fn () => $this->pageCache->restore(),
            fn () => $this->consentCache->restore(),
            fn () => parent::tearDown()
        );
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(Store::XML_PATH_USE_REWRITES, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAPageIsGatedAndTheCacheServesTheGatedPage(): void
    {
        $body = $this->dispatchCached('/' . self::PAGE);

        $this->assertGated($body);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(Store::XML_PATH_USE_REWRITES, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GateSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithHoldingBackOffThePageIsLeftAsRenderedAndCachedSo(): void
    {
        $body = $this->dispatchCached('/' . self::PAGE);

        $this->assertUntouched($body);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(Store::XML_PATH_USE_REWRITES, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GateSettings::XML_PATH_SKIP_PATHS, "/checkout\n/" . self::PAGE, ScopeInterface::SCOPE_STORE, 'default')]
    public function testANeverBlockPageIsLeftAsRenderedAndCachedSo(): void
    {
        self::assertSame('/', $this->basePath(), 'The store\'s links start at the host\'s root.');

        $body = $this->dispatchCached('/' . self::PAGE);

        $this->assertUntouched($body);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(Store::XML_PATH_USE_REWRITES, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(GateSettings::XML_PATH_SKIP_PATHS, '/' . self::PAGE, ScopeInterface::SCOPE_STORE, 'default')]
    public function testAPageWhosePathOnlyStartsLikeANeverBlockPageIsGated(): void
    {
        $body = $this->dispatchCached('/' . self::SIBLING);

        $this->assertGated($body);
    }

    /**
     * Store the rule and the two pages, dispatch the address once, and check the page cache serves the rendered page
     * for it
     *
     * @param string $address
     * @return string the rendered body
     */
    private function dispatchCached(string $address): string
    {
        $this->storeRule();
        $this->savePage(self::PAGE);
        $this->savePage(self::SIBLING);
        $this->dispatch($address);

        self::assertSame(200, $this->response()->getHttpResponseCode());
        self::assertSame('MISS', $this->header('X-Magento-Cache-Debug'));
        $rendered = (string) $this->response()->getBody();
        self::assertStringContainsString('data-fixture="tracker"', $rendered, 'The test page is rendered.');
        $stored = $this->storedPage();
        self::assertInstanceOf(HttpResponse::class, $stored, 'The page cache holds the page for the address.');
        self::assertSame($rendered, (string) $stored->getBody(), 'The page cache serves the page as rendered.');

        return $rendered;
    }

    private function assertGated(string $body): void
    {
        self::assertStringNotContainsString(self::TRACKER, $body);
        self::assertMatchesRegularExpression(
            '#<script type="text/plain" data-consent-category="[^"]+"[^>]* src="https://tracker\.example/t\.js"#',
            $body,
            'The tracker is held back.'
        );
        self::assertStringContainsString(self::BY_HAND, $body, 'The script held back by hand stays held back.');
    }

    private function assertUntouched(string $body): void
    {
        self::assertStringContainsString(self::TRACKER, $body, 'The tracker is left as rendered.');
        self::assertStringContainsString(self::BY_HAND, $body, 'The script held back by hand stays held back.');
    }

    /**
     * Run every cleanup step, then throw the first failure among them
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
     * Store a rule for the tracker's address and announce the change, so the store's rule set is read anew
     *
     * @return void
     */
    private function storeRule(): void
    {
        $factory = $this->_objectManager->get(BlockingRuleFactoryInterface::class);
        self::assertInstanceOf(BlockingRuleFactoryInterface::class, $factory);
        $repository = $this->_objectManager->get(BlockingRuleRepositoryInterface::class);
        self::assertInstanceOf(BlockingRuleRepositoryInterface::class, $repository);
        $repository->save($factory->create(RuleTarget::ScriptSrc, 'tracker.example', 'marketing', 'Ads'));
        $this->policyChange()->flush();
        $this->resetShared();
    }

    /**
     * Save an active content page for every store, holding the tracker and the script held back by hand
     *
     * @param string $identifier
     * @return void
     */
    private function savePage(string $identifier): void
    {
        $page = $this->_objectManager->create(Page::class);
        self::assertInstanceOf(Page::class, $page);
        $page->setIdentifier($identifier)
            ->setTitle('Fixture ' . $identifier)
            ->setContent('<div class="fixture">' . self::TRACKER . self::BY_HAND . '</div>')
            ->setPageLayout('1column')
            ->setIsActive(true);
        $page->setData('stores', [0]);
        $repository = $this->_objectManager->get(PageRepositoryInterface::class);
        self::assertInstanceOf(PageRepositoryInterface::class, $repository);
        $repository->save($page);
    }

    /**
     * The path of the default store's base address, as the gate reads it
     *
     * @return string
     */
    private function basePath(): string
    {
        $basePath = $this->_objectManager->get(StoreBasePathInterface::class);
        self::assertInstanceOf(StoreBasePathInterface::class, $basePath);

        return $basePath->forStore((int) $this->defaultStore()->getId());
    }

    /**
     * Make the default store build its base addresses again from the configuration the test set
     *
     * The store keeps every base address it built; another test may have built one before the rewrites were on.
     *
     * @return void
     */
    private function forgetBaseAddresses(): void
    {
        (new \ReflectionProperty(Store::class, '_baseUrlCache'))->setValue($this->defaultStore(), []);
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

    private function response(): HttpResponse
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);

        return $response;
    }

    private function header(string $name): ?string
    {
        $header = $this->response()->getHeader($name);

        return $header instanceof HeaderInterface ? $header->getFieldValue() : null;
    }

    private function resetShared(): void
    {
        $rules = $this->_objectManager->get(StoreRuleSetInterface::class);
        self::assertInstanceOf(StoreRuleSet::class, $rules);
        $rules->_resetState();
        $policy = $this->_objectManager->get(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicy::class, $policy);
        $policy->_resetState();
    }

    private function policyChange(): PolicyChangeInterface
    {
        $change = $this->_objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);

        return $change;
    }

    private function headTagManager(): HeadTagManagerInterface
    {
        $manager = $this->_objectManager->get(HeadTagManagerInterface::class);
        self::assertInstanceOf(HeadTagManagerInterface::class, $manager);

        return $manager;
    }

    private function defaultStore(): Store
    {
        $storeManager = $this->_objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);
        $store = $storeManager->getDefaultStoreView();
        self::assertInstanceOf(Store::class, $store);

        return $store;
    }
}
