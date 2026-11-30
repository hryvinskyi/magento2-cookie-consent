<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Hryvinskyi\CookieConsent\Model\Admin\Overview\OverviewLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Page\AdminPageExistsInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpInterface;
use Hryvinskyi\CookieConsent\Model\Check\StorefrontInterface;
use Hryvinskyi\CookieConsent\Model\TextHelp\TextHelp;
use Hryvinskyi\CookieConsent\Model\Wizard\ConsentWizardData;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\TextHelpSection;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsTheWizard;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The consent wizard's page, rendered by the real admin through the wizard package's route: its page configuration
 * carries the consent plug-in and its import, the plug-in's wording, the settings of the Rules and Texts steps, the
 * draft items and the plug-in's data with every section of these steps; the check and live items' endpoints and the
 * linked pages are addresses of the session
 *
 * The parent class adds the access tests for the setup's access rule. The plug-in's built file is not run here: the
 * page is checked for what it asks for. The text-help pool starts each test empty, whatever provider an installed
 * module contributes, so the page shows the module's own text help: none.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class ConsentWizardPageTest extends AbstractBackendController
{
    use AsksAsTheWizard;

    private const PAGE = 'backend/hryvinskyi_setup_wizard/wizard/index/id/cookie_consent';
    private const CONTRACT = __DIR__ . '/../../../_contract/consent-wizard.json';

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::setup';

    /**
     * @var string
     */
    protected $uri = self::PAGE;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_GET;

    /**
     * Empty the text-help pool and build the objects that hold the facade again
     *
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $objectManager = $this->testObjectManager();
        $objectManager->configure([TextHelp::class => ['arguments' => ['textHelpProviders' => []]]]);
        $holders = [TextHelp::class, TextHelpInterface::class, TextHelpSection::class, ConsentWizardData::class];
        foreach ($holders as $holder) {
            $objectManager->removeSharedInstance($holder);
        }
    }

    public function testPageCarriesThePlugInItsWordingSettingsItemsAndData(): void
    {
        $xpath = $this->page();
        $config = $this->config($xpath);

        self::assertSame('cookie_consent', $this->at($config, 'wizard', 'id'));
        self::assertSame('Set up cookie consent', $this->at($config, 'wizard', 'title'));
        self::assertSame(
            [['id' => 'cookie_consent', 'module' => '@hryvinskyi/cookie-consent-setup']],
            $config['plugins'] ?? null
        );
        self::assertStringContainsString(
            '/Hryvinskyi_CookieConsent/js/setup-wizard/consent.js',
            $this->imports($xpath)['@hryvinskyi/cookie-consent-setup'] ?? ''
        );

        $phrases = $config['phrases'] ?? null;
        self::assertIsArray($phrases);
        $expected = $this->contract()['phrases'] ?? null;
        self::assertIsArray($expected);
        foreach ($expected as $key => $text) {
            self::assertSame($text, $phrases[$key] ?? null, (string) $key);
        }

        $state = $config['state'] ?? null;
        self::assertIsArray($state);
        self::assertIsArray($state['settings'] ?? null);
        $steps = array_column($state['settings'], 'step', 'key');
        foreach (['model', 'privacy_signal', 'lifetime', 'reload_on_withdraw', 'retention'] as $key) {
            self::assertSame('rules', $steps[$key] ?? null, $key);
        }
        foreach ([
            'text_title',
            'text_message',
            'text_accept',
            'text_reject',
            'text_choose',
            'text_link',
            'privacy_page',
            'keep_default_texts',
        ] as $key) {
            self::assertSame('texts', $steps[$key] ?? null, $key);
        }
        self::assertIsArray($state['items'] ?? null);
        self::assertSame(
            ['categories', 'trackers', 'blocking', 'revision', 'live', 'check'],
            array_keys($state['items'])
        );

        $data = $this->at($config, 'extensions', 'cookie_consent');
        self::assertIsArray($data);
        self::assertSame(['v', 'locales', 'limits', 'textHelp', 'rows'], array_slice(array_keys($data), 0, 5));
        self::assertSame(1, $data['v']);
        self::assertIsArray($data['locales']);
        self::assertArrayHasKey('default', $data['locales']);
        self::assertArrayHasKey('store:' . $this->storeViewId(), $data['locales']);
        self::assertSame(1000, $this->at($data, 'limits', 'texts', 'text_message', 'maxLength'));
        self::assertSame(['present' => false], $data['textHelp']);
    }

    public function testTheCheckItemsEndpointsAndTheLinksAreAddressesOfTheSession(): void
    {
        $config = $this->config($this->page());

        $endpoints = $this->at($config, 'endpoints', 'items', 'check');
        self::assertIsArray($endpoints);
        self::assertSame(['start', 'inspect', 'status', 'stop', 'latest'], array_keys($endpoints));
        foreach ($endpoints as $name => $address) {
            self::assertIsString($address);
            self::assertMatchesRegularExpression('#/cookieconsent/check/' . $name . '/key/[0-9a-f]+/#', $address);
        }
        $liveSave = $this->at($config, 'endpoints', 'items', 'live', 'save');
        self::assertIsString($liveSave);
        self::assertMatchesRegularExpression('#/cookieconsent/wizard_live/save/key/[0-9a-f]+/#', $liveSave);

        $links = $this->at($config, 'extensions', 'cookie_consent', 'links');
        self::assertIsArray($links);
        self::assertSame(['declaration', 'observed', 'overview'], array_keys($links));
        foreach (['declaration', 'overview'] as $page) {
            self::assertIsString($links[$page]);
            self::assertMatchesRegularExpression('#/cookieconsent/' . $page . '/index/key/[0-9a-f]+/#', $links[$page]);
        }
        $observed = $this->testObjectManager()->get(AdminPageExistsInterface::class);
        self::assertInstanceOf(AdminPageExistsInterface::class, $observed);
        self::assertSame(
            $observed->exists(OverviewLinks::OBSERVED_ROUTE),
            is_string($links['observed']),
            'the Observed page is linked exactly when it is there'
        );

        $check = $this->at($config, 'extensions', 'cookie_consent', 'check');
        self::assertIsArray($check);
        self::assertIsBool($check['testMode'] ?? null);
        self::assertContains(
            ['scope' => 'store:' . $this->storeViewId(), 'address' => $this->testAddress()],
            (array) ($check['stores'] ?? [])
        );
        self::assertContains(
            ['scope' => 'default', 'store' => 'store:' . $this->storeViewId()],
            (array) ($check['resolve'] ?? [])
        );
    }

    public function testRoleWithoutTheSetupRuleIsDenied(): void
    {
        $this->denyRules(['Hryvinskyi_CookieConsent::setup']);
        $this->follow(self::PAGE);

        self::assertSame(403, $this->httpResponse()->getHttpResponseCode());
        self::assertStringNotContainsString('admin-setup-wizard-config', (string) $this->httpResponse()->getBody());
    }

    /**
     * Render the wizard's page and parse it
     *
     * @return \DOMXPath
     */
    private function page(): \DOMXPath
    {
        $this->follow(self::PAGE);
        $response = $this->httpResponse();
        self::assertSame(200, $response->getHttpResponseCode(), (string) $response->getBody());
        $document = new \DOMDocument();
        $errors = libxml_use_internal_errors(true);
        $document->loadHTML((string) $response->getBody());
        libxml_clear_errors();
        libxml_use_internal_errors($errors);

        return new \DOMXPath($document);
    }

    /**
     * The page configuration the page printed: the page part of the island's document
     *
     * @param \DOMXPath $xpath
     * @return array<mixed>
     */
    private function config(\DOMXPath $xpath): array
    {
        $scripts = $this->elements(
            $xpath,
            '//div[@data-role="admin-setup-wizard"]/script[@type="application/json"]'
            . '[@data-role="admin-setup-wizard-config"]'
        );
        self::assertCount(1, $scripts);
        $decoded = json_decode($scripts[0]->textContent, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        self::assertIsArray($decoded['page'] ?? null);

        return $decoded['page'];
    }

    /**
     * The import map the page printed
     *
     * @param \DOMXPath $xpath
     * @return array<string, string>
     */
    private function imports(\DOMXPath $xpath): array
    {
        $maps = $this->elements($xpath, '//script[@type="importmap"]');
        self::assertCount(1, $maps);
        $map = json_decode($maps[0]->textContent, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($map);
        self::assertIsArray($map['imports'] ?? null);
        $imports = [];
        foreach ($map['imports'] as $specifier => $address) {
            self::assertIsString($address);
            $imports[(string) $specifier] = $address;
        }

        return $imports;
    }

    /**
     * The elements an XPath expression selects
     *
     * @param \DOMXPath $xpath
     * @param string $expression
     * @return list<\DOMElement>
     */
    private function elements(\DOMXPath $xpath, string $expression): array
    {
        $found = [];
        $nodes = $xpath->query($expression);
        foreach ($nodes === false ? [] : $nodes as $node) {
            if ($node instanceof \DOMElement) {
                $found[] = $node;
            }
        }

        return $found;
    }

    /**
     * The test address of the default store view: its secure base with the test mode parameter
     *
     * @return string
     */
    private function testAddress(): string
    {
        $storefront = $this->testObjectManager()->get(StorefrontInterface::class);
        self::assertInstanceOf(StorefrontInterface::class, $storefront);

        return $storefront->secureBase($this->storeViewId()) . '?consent_test=1';
    }

    /**
     * The consent wizard's contract fixture
     *
     * @return array<mixed>
     */
    private function contract(): array
    {
        $json = file_get_contents(self::CONTRACT);
        self::assertIsString($json);
        $contract = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($contract);

        return $contract;
    }
}
