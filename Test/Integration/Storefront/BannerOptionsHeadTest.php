<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\CookieConsent\Api\RuntimeScriptInterface;
use Hryvinskyi\CookieConsent\Model\Banner\StoreBannerTexts;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\BannerColours;
use Hryvinskyi\CookieConsent\Model\Config\BannerSettings;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAssembler;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\BannerPhrasesTranslation;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SecondStoreTranslation;
use Hryvinskyi\CookieConsent\Test\Integration\Storefront\Fixture\PageCacheSwitch;
use Hryvinskyi\HeadTagManager\Api\HeadTagManagerInterface;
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
 * A storefront page through real dispatch carries the banner's options in its settings element: the fixed keys,
 * the store view's look and own colours (a stored colour in the kept form, a value that holds no colour and a colour
 * never set as empty), and its wording in its own language
 *
 * The module's cache type is switched on and emptied for each test and the full-page cache is off, so each dispatch
 * renders; both are put back as they were afterwards.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class BannerOptionsHeadTest extends AbstractController
{
    private const OPTION_KEYS = [
        'look', 'layout', 'barPosition', 'corner', 'scheme', 'corners', 'buttons', 'accent', 'backgroundColour',
        'textColour', 'buttonTextColour', 'trigger', 'zIndex', 'privacyUrl', 'textTitle', 'textMessage', 'textAccept',
        'textReject', 'textChoose', 'textLink', 'textRenewalTitle', 'textRenewalMessage', 'textSignalNotice',
        'textSaved',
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
        $this->assembler()->_resetState();
        $this->headTagManager()->clear();
    }

    protected function tearDown(): void
    {
        $this->headTagManager()->clear();
        $this->assembler()->_resetState();
        $this->pageCache->restore();
        $this->consentCache->restore();
        SecondStoreTranslation::cleanCache();
        parent::tearDown();
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(BannerSettings::XML_PATH_LOOK, 'paper', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(BannerSettings::XML_PATH_ACCENT, '#1A2B3C', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(BannerColours::XML_PATH_BACKGROUND, ' #ABCDEF ', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(BannerColours::XML_PATH_TEXT, 'red', ScopeInterface::SCOPE_STORE, 'default')]
    public function testThePagesSettingsElementCarriesTheBannerOptions(): void
    {
        $this->dispatch('/');

        $options = $this->options();
        self::assertSame(self::OPTION_KEYS, array_keys($options));
        self::assertSame('paper', $options['look']);
        self::assertSame('#1a2b3c', $options['accent']);
        self::assertSame('#abcdef', $options['backgroundColour']);
        self::assertSame('', $options['textColour']);
        self::assertSame('', $options['buttonTextColour']);
        self::assertSame(900, $options['zIndex']);
        self::assertSame('We use cookies', $options['textTitle']);
        self::assertSame('', $options['privacyUrl']);
    }

    #[AppIsolation(true)]
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', 'de_DE', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testAGermanStoreViewsPageCarriesTheGermanPhrases(): void
    {
        BannerPhrasesTranslation::write();
        $storeManager = $this->_objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);
        // The test process resolved its locale for the default store before this test began; a request of the second
        // store view resolves that store view's locale, so its store and locale are set as that request has them.
        $storeManager->setCurrentStore(SecondStoreTranslation::STORE_CODE);
        $localeResolver = $this->_objectManager->get(ResolverInterface::class);
        self::assertInstanceOf(ResolverInterface::class, $localeResolver);
        $localeResolver->setLocale(SecondStoreTranslation::LOCALE);
        $translate = $this->_objectManager->get(TranslateInterface::class);
        self::assertInstanceOf(TranslateInterface::class, $translate);
        $translate->setLocale(SecondStoreTranslation::LOCALE);
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setParam(StoreManagerInterface::PARAM_NAME, SecondStoreTranslation::STORE_CODE);

        $this->dispatch('/');

        $options = $this->options();
        self::assertSame(
            BannerPhrasesTranslation::GERMAN[StoreBannerTexts::XML_PATH_TITLE],
            $options['textTitle']
        );
        self::assertSame(
            BannerPhrasesTranslation::GERMAN[StoreBannerTexts::XML_PATH_SAVED],
            $options['textSaved']
        );
    }

    /**
     * The options in the settings element of the page the last dispatch rendered
     *
     * @return array<array-key, mixed>
     */
    private function options(): array
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);
        $element = '#<script[^>]*id="hryvinskyi-cookie-consent-config"[^>]*>(.*?)</script>#s';
        if (preg_match($element, (string) $response->getBody(), $match) !== 1) {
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
}
