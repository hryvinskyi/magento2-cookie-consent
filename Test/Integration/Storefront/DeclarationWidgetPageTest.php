<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\DeclarationInterface;
use Hryvinskyi\CookieConsent\Api\PolicyCacheTagInterface;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\BannerSettings;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Declaration\StoreDeclaration;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Storefront\Fixture\PageCacheSwitch;
use Laminas\Http\Header\HeaderInterface;
use Magento\Cms\Model\Page;
use Magento\Framework\App\PageCache\Kernel;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * A content page that holds both widgets, through a real storefront dispatch: the declaration with its tables and the
 * card hidden for the browser, no consent id in the markup, the settings link, the store's policy tag on the page so
 * the built-in page cache stores it, a change of the declaration that purges the page, and the footer's item present
 * for the footer style and absent for the floating button
 *
 * The module's cache type and the page cache are switched on and emptied for each test and put back as they were,
 * emptied again.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class DeclarationWidgetPageTest extends AbstractController
{
    private const IDENTIFIER = 'cookie-policy-widgets';
    private const PATTERN = '_cc_widget_later';
    private const CONTENT = '{{widget type="Hryvinskyi\\\\CookieConsent\\\\Block\\\\Widget\\\\Declaration"}}'
        . '<p>{{widget type="Hryvinskyi\\\\CookieConsent\\\\Block\\\\Widget\\\\SettingsLink"'
        . ' label="Manage cookies"}}</p>';

    /**
     * @var CacheTypeSwitch|null
     */
    private ?CacheTypeSwitch $consentCache = null;

    /**
     * @var PageCacheSwitch|null
     */
    private ?PageCacheSwitch $pageCache = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policyChange()->flush();
        $this->consentCache = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->pageCache = new PageCacheSwitch();
        $this->declarationReader()->_resetState();
        $this->createPage();
    }

    protected function tearDown(): void
    {
        $failure = null;
        foreach ([
            fn () => $this->policyChange()->flush(),
            fn () => $this->declarationReader()->_resetState(),
            fn () => $this->pageCache?->restore(),
            fn () => $this->consentCache?->restore(),
            fn () => parent::tearDown(),
        ] as $step) {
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

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testThePageHoldsTheDeclarationItsTablesAndAHiddenCardWithNothingOfTheVisitor(): void
    {
        $this->dispatchUncached();

        $body = $this->body();
        self::assertSame(1, substr_count($body, 'data-consent-ui="declaration"'), 'One card.');
        self::assertMatchesRegularExpression('#<div class="hcc-decl__card"[^>]*\shidden>#', $body);
        self::assertStringContainsString('<section data-consent-category="necessary">', $body);
        self::assertStringContainsString('hcc-declaration__table', $body);
        self::assertStringContainsString('form_key', $body, 'The tables list the store\'s trackers.');
        self::assertStringContainsString('Cookies in this shop', $body);
        $start = (int) strpos($body, 'hryvinskyi-cc-declaration');
        $widget = substr($body, $start, (int) strpos($body, 'Manage cookies', $start) - $start);
        self::assertDoesNotMatchRegularExpression(
            '/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i',
            $widget,
            'No consent id is in the markup.'
        );
        self::assertMatchesRegularExpression(
            '#<button type="button"\s+class="hcc-settings-link"\s+'
            . 'data-consent-action="preferences">Manage cookies</button>#',
            $body
        );
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testThePageCarriesThePolicyTagAndTheCacheStoresIt(): void
    {
        $this->dispatchUncached();

        self::assertStringContainsString($this->storeTag(), (string) $this->header('X-Magento-Tags'));
        $hit = $this->kernel()->load();
        self::assertInstanceOf(HttpResponse::class, $hit, 'The page is stored by the built-in page cache.');
        self::assertSame($this->body(), (string) $hit->getBody());
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAddingATrackerAndFlushingPurgesThePage(): void
    {
        $this->dispatchUncached();
        self::assertInstanceOf(HttpResponse::class, $this->kernel()->load());

        $factory = $this->_objectManager->get(TrackerFactoryInterface::class);
        self::assertInstanceOf(TrackerFactoryInterface::class, $factory);
        $repository = $this->_objectManager->get(TrackerRepositoryInterface::class);
        self::assertInstanceOf(TrackerRepositoryInterface::class, $repository);
        $repository->save($factory->manual(self::PATTERN, StorageKind::Cookie, 'marketing', 'Ads', '', 'Ads.'));
        $this->policyChange()->flush();

        self::assertFalse($this->kernel()->load(), 'The flush removed the page that holds the widget.');
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(BannerSettings::XML_PATH_TRIGGER, 'footer', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheFooterCarriesTheItemForTheFooterStyle(): void
    {
        $this->dispatchUncached();

        self::assertMatchesRegularExpression(
            '#<li class="nav item">\s*<a href="[^"]*"\s+data-consent-action="preferences">Cookie settings</a>\s*</li>#',
            $this->body()
        );
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(BannerSettings::XML_PATH_TRIGGER, 'float', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheFooterHasNoItemForTheFloatingButton(): void
    {
        $this->dispatchUncached();

        self::assertDoesNotMatchRegularExpression(
            '#<li class="nav item">\s*<a href="[^"]*"\s+data-consent-action="preferences">#',
            $this->body()
        );
    }

    private function createPage(): void
    {
        $page = $this->_objectManager->create(Page::class);
        self::assertInstanceOf(Page::class, $page);
        $page->setData([
            'title' => 'Cookie policy',
            'identifier' => self::IDENTIFIER,
            'stores' => [0],
            'is_active' => 1,
            'page_layout' => '1column',
            'content' => self::CONTENT,
        ]);
        $page->save();
    }

    /**
     * Dispatch the page, after making sure the page cache has nothing to answer it with
     *
     * @return void
     */
    private function dispatchUncached(): void
    {
        self::assertFalse(
            $this->kernel()->load(),
            'The page cache already answers the request; it was not emptied before the dispatch.'
        );
        $this->dispatch('/' . self::IDENTIFIER);
    }

    private function kernel(): Kernel
    {
        $kernel = $this->_objectManager->get(Kernel::class);
        self::assertInstanceOf(Kernel::class, $kernel);

        return $kernel;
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
        $storeManager = $this->_objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return $tag->forStore((int) $storeManager->getDefaultStoreView()?->getId());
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
