<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Hryvinskyi\CookieConsent\Model\Banner\Preview\PreviewAssetsInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\BannerPhrasesTranslation;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SecondStoreTranslation;
use Hryvinskyi\CookieConsent\ViewModel\Admin\BannerPreview;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\View\Asset\Repository;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The configuration page's banner preview through a real admin dispatch: drawn once, inside the Banner fieldset only,
 * with a page config whose addresses resolve to the module's files, the storefront templates, and the default texts
 * of the scope (a store view's in its own language), the field logic started on it the platform's way and the entry
 * module loaded through the admin's module script
 *
 * The parent class adds the page's access tests.
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class ConfigBannerPreviewTest extends AbstractBackendController
{
    private const SECTION = 'hryvinskyi_cookie_consent';

    /**
     * @var string
     */
    protected $resource = 'Magento_Config::config';

    /**
     * @var string
     */
    protected $uri = 'backend/admin/system_config/edit/section/' . self::SECTION;

    protected function tearDown(): void
    {
        SecondStoreTranslation::cleanCache();
        parent::tearDown();
    }

    public function testThePreviewIsDrawnOnceInsideTheBannerFieldsetBeforeItsRows(): void
    {
        $xpath = $this->page('');

        $roots = $xpath->query('//*[@id="' . BannerPreview::ROOT_ID . '"]');
        self::assertNotFalse($roots);
        self::assertSame(1, $roots->length);
        $inBanner = $xpath->query(
            '//fieldset[@id="' . self::SECTION . '_banner"]//*[@id="' . BannerPreview::ROOT_ID . '"]'
            . '[following::tr[@id="row_' . self::SECTION . '_banner_look"]]'
        );
        self::assertNotFalse($inBanner);
        self::assertSame(1, $inBanner->length);
        foreach (['general', 'consent', 'texts', 'observations', 'gate', 'developer'] as $fieldset) {
            $elsewhere = $xpath->query(
                '//fieldset[@id="' . self::SECTION . '_' . $fieldset . '"]//*[@id="' . BannerPreview::ROOT_ID . '"]'
            );
            self::assertNotFalse($elsewhere);
            self::assertSame(0, $elsewhere->length, $fieldset);
        }
    }

    public function testThePageConfigsAddressesResolveToTheModulesFiles(): void
    {
        $config = $this->pageConfig($this->page(''));

        $repository = $this->_objectManager->get(Repository::class);
        self::assertInstanceOf(Repository::class, $repository);
        foreach ([
            'host' => PreviewAssetsInterface::HOST,
            'banner' => PreviewAssetsInterface::BANNER,
            'trigger' => PreviewAssetsInterface::TRIGGER,
            'styles' => PreviewAssetsInterface::STYLES,
        ] as $key => $fileId) {
            $address = $config[$key] ?? null;
            self::assertIsString($address, $key);
            self::assertSame($repository->getUrl($fileId), $address, $key);
            self::assertFileExists($repository->createAsset($fileId)->getSourceFile(), $key);
        }
    }

    public function testThePageConfigCarriesTheTemplatesTheFieldsAndTheDefaultTexts(): void
    {
        $config = $this->pageConfig($this->page(''));

        $templates = $config['templates'] ?? null;
        self::assertIsString($templates);
        self::assertStringContainsString('<template id="hryvinskyi-cookie-consent-banner">', $templates);
        self::assertStringContainsString('<template id="hryvinskyi-cookie-consent-trigger">', $templates);
        $fields = $config['fields'] ?? null;
        self::assertIsArray($fields);
        self::assertSame('look', $fields[self::SECTION . '_banner_look'] ?? null);
        self::assertSame('textTitle', $fields[self::SECTION . '_texts_title'] ?? null);
        $defaults = $config['defaults'] ?? null;
        self::assertIsArray($defaults);
        self::assertSame('We use cookies', $defaults['textTitle'] ?? null);
        self::assertSame([], $config['inherited'] ?? null);
    }

    public function testTheFieldLogicAndTheEntryModuleAreLoadedThePlatformsWay(): void
    {
        $xpath = $this->page('');

        $init = $xpath->query('//script[@type="text/x-magento-init"][contains(., "banner-fields")]');
        self::assertNotFalse($init);
        self::assertSame(1, $init->length);
        $repository = $this->_objectManager->get(Repository::class);
        self::assertInstanceOf(Repository::class, $repository);
        $entry = $xpath->query(
            '//script[@type="module"][@src="' . $repository->getUrl(BannerPreview::ENTRY) . '"]'
        );
        self::assertNotFalse($entry);
        self::assertSame(1, $entry->length);
        $map = $xpath->query('//script[@type="importmap"]');
        self::assertNotFalse($map);
        self::assertGreaterThanOrEqual(1, $map->length);
    }

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', 'de_DE', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testAStoreViewScopeTakesTheStoreViewsDefaultTextsAndInheritedValues(): void
    {
        BannerPhrasesTranslation::write();

        $config = $this->pageConfig($this->page('/store/' . SecondStoreTranslation::storeId()));

        $defaults = $config['defaults'] ?? null;
        self::assertIsArray($defaults);
        self::assertSame('Wir verwenden Cookies', $defaults['textTitle'] ?? null);
        self::assertSame('Alle ablehnen', $defaults['textReject'] ?? null);
        $inherited = $config['inherited'] ?? null;
        self::assertIsArray($inherited);
        self::assertSame('ink', $inherited[self::SECTION . '_banner_look'] ?? null);
    }

    /**
     * The page's markup at a scope, as a document to query
     *
     * @param string $scope the scope's part of the address, empty for the default scope
     * @return \DOMXPath
     */
    private function page(string $scope): \DOMXPath
    {
        $this->dispatch($this->uri . $scope);
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);
        $document = new \DOMDocument();
        self::assertTrue($document->loadHTML((string) $response->getBody(), LIBXML_NOERROR));

        return new \DOMXPath($document);
    }

    /**
     * The page config the preview prints, decoded
     *
     * @param \DOMXPath $xpath
     * @return array<mixed>
     */
    private function pageConfig(\DOMXPath $xpath): array
    {
        $scripts = $xpath->query(
            '//*[@id="' . BannerPreview::ROOT_ID . '"]'
            . '/script[@type="application/json"][@data-role="hryvinskyi-cookie-consent-preview-config"]'
        );
        self::assertNotFalse($scripts);
        self::assertSame(1, $scripts->length);
        $script = $scripts->item(0);
        self::assertInstanceOf(\DOMElement::class, $script);
        $config = json_decode($script->textContent, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($config);

        return $config;
    }
}
