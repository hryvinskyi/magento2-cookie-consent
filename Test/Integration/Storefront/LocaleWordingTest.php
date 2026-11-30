<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\CookieConsent\Api\DeclarationInterface;
use Hryvinskyi\CookieConsent\Api\RuntimeScriptInterface;
use Hryvinskyi\CookieConsent\Model\Banner\StoreBannerTexts;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Declaration\StoreDeclaration;
use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAssembler;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SecondStoreTranslation;
use Hryvinskyi\CookieConsent\Test\Integration\Storefront\Fixture\PageCacheSwitch;
use Hryvinskyi\HeadTagManager\Api\HeadTagManagerInterface;
use Magento\Framework\App\Area;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\TranslateInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * A store view whose locale is German shows the module's own German wording, with no store text and no translation
 * written for the test: the page's banner (its default title, which the settings element carries, and the fixed
 * wording of the banner template) and the declaration fragment's category names come from the module's German
 * translation file
 *
 * The translation cache is cleaned before and after each test, so the wording is read from the module's files and
 * not from a dictionary an earlier run cached. The module's cache type is switched on and emptied and the full-page
 * cache is off, so each dispatch renders; both are put back as they were afterwards.
 */
#[AppArea('frontend')]
#[AppIsolation(true)]
#[DbIsolation(true)]
class LocaleWordingTest extends AbstractController
{
    private const STORE = SecondStoreTranslation::STORE_CODE;
    private const LOCALE = 'de_DE';
    private const DECLARATION = '/cookie-consent/ui/declaration';

    /**
     * The module's German wording of the banner's default title
     */
    private const GERMAN_TITLE = 'Wir verwenden Cookies';

    /**
     * The module's German wording of the privacy-signal notice's button that opens the preferences
     */
    private const GERMAN_CHANGE = 'Ändern';

    /**
     * The module's German name of the built-in statistics category
     */
    private const GERMAN_STATISTICS = 'Statistik';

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
        SecondStoreTranslation::cleanCache();
        $this->consentCache = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->pageCache = new PageCacheSwitch();
        $this->pageCache->off();
        $this->assembler()->_resetState();
        $this->declarationReader()->_resetState();
        $this->headTagManager()->clear();
    }

    protected function tearDown(): void
    {
        $this->headTagManager()->clear();
        $this->declarationReader()->_resetState();
        $this->assembler()->_resetState();
        $this->pageCache?->restore();
        $this->consentCache?->restore();
        SecondStoreTranslation::cleanCache();
        parent::tearDown();
    }

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', self::LOCALE, ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(StoreBannerTexts::XML_PATH_TITLE, '', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testTheBannerOfAGermanStoreViewSpeaksGermanWithNoStoreText(): void
    {
        $this->asTheGermanStoreView();

        $this->dispatch('/');

        $body = $this->body();
        self::assertSame(self::GERMAN_TITLE, $this->options($body)['textTitle'] ?? null, 'The default title.');
        $template = '#<template id="hryvinskyi-cookie-consent-banner">(.*?)</template>#s';
        if (preg_match($template, $body, $banner) !== 1) {
            self::fail('The page has no banner template.');
        }
        if (preg_match('#data-consent-action="preferences">([^<]*)</button>#', $banner[1], $change) !== 1) {
            self::fail('The banner template has no change button in its notice.');
        }
        self::assertSame(self::GERMAN_CHANGE, html_entity_decode(trim($change[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', self::LOCALE, ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testTheDeclarationFragmentOfAGermanStoreViewNamesTheCategoriesInGerman(): void
    {
        $this->asTheGermanStoreView();

        $this->dispatch(self::DECLARATION);

        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);
        self::assertSame(200, $response->getStatusCode());
        $heading = '#<section data-consent-category="statistics">\s*<h3>([^<]*)</h3>#';
        if (preg_match($heading, $this->body(), $name) !== 1) {
            self::fail('The fragment has no statistics section with a heading.');
        }
        self::assertSame(self::GERMAN_STATISTICS, html_entity_decode($name[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * Make the next dispatch a request of the German store view
     *
     * The test process resolved its store and locale for the default store, and loaded the storefront's translations
     * in that locale, before this test began; a request of the second store view resolves that store view's and loads
     * the translations in its locale, so its store, locale and translations are set as that request has them.
     *
     * @return void
     */
    private function asTheGermanStoreView(): void
    {
        $storeManager = $this->_objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);
        $storeManager->setCurrentStore(self::STORE);
        $localeResolver = $this->_objectManager->get(ResolverInterface::class);
        self::assertInstanceOf(ResolverInterface::class, $localeResolver);
        $localeResolver->setLocale(self::LOCALE);
        $translate = $this->_objectManager->get(TranslateInterface::class);
        self::assertInstanceOf(TranslateInterface::class, $translate);
        $translate->setLocale(self::LOCALE);
        $translate->loadData(Area::AREA_FRONTEND, true);
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setParam(StoreManagerInterface::PARAM_NAME, self::STORE);
    }

    /**
     * The banner options in the page's settings element
     *
     * @param string $body
     * @return array<array-key, mixed>
     */
    private function options(string $body): array
    {
        $element = '#<script[^>]*id="hryvinskyi-cookie-consent-config"[^>]*>(.*?)</script>#s';
        if (preg_match($element, $body, $match) !== 1) {
            self::fail('The page has no settings element.');
        }
        $document = json_decode($match[1], true, 64, JSON_THROW_ON_ERROR);
        self::assertIsArray($document);
        $ui = $document['ui'] ?? null;
        self::assertIsArray($ui);
        $options = $ui['options'] ?? null;
        self::assertIsArray($options);

        return $options;
    }

    private function body(): string
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);

        return (string) $response->getBody();
    }

    private function assembler(): RuntimeAssembler
    {
        $assembler = $this->_objectManager->get(RuntimeScriptInterface::class);
        self::assertInstanceOf(RuntimeAssembler::class, $assembler);

        return $assembler;
    }

    private function declarationReader(): StoreDeclaration
    {
        $reader = $this->_objectManager->get(DeclarationInterface::class);
        self::assertInstanceOf(StoreDeclaration::class, $reader);

        return $reader;
    }

    private function headTagManager(): HeadTagManagerInterface
    {
        $manager = $this->_objectManager->get(HeadTagManagerInterface::class);
        self::assertInstanceOf(HeadTagManagerInterface::class, $manager);

        return $manager;
    }
}
