<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\BannerSettings;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\DeveloperSettings;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\Runtime\ActiveParts;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPool;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPoolInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAddressesInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\SettingsDocument;
use Hryvinskyi\CookieConsent\Model\Runtime\SettingsDocumentInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The settings document through the real container: each store's own REST addresses and policy, the platform's
 * static addresses, the banner's options, the console log and trigger settings, whether the request is a test
 * request, and an empty object where no part has a slice
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class SettingsDocumentTest extends TestCase
{
    private const SECOND_STORE = 'fixture_second_store';

    /** The banner's options every UI module receives, in their order */
    private const OPTION_KEYS = [
        'look', 'layout', 'barPosition', 'corner', 'scheme', 'corners', 'buttons', 'accent', 'trigger', 'zIndex',
        'privacyUrl', 'textTitle', 'textMessage', 'textAccept', 'textReject', 'textChoose', 'textLink',
        'textRenewalTitle', 'textRenewalMessage', 'textSignalNotice', 'textSaved',
    ];

    /** The parts the composition root requires; none of them has a slice */
    private const REQUIRED = [
        'config', 'consent', 'logger', 'clock', 'id', 'cookie-jar', 'page', 'signals', 'pending-receipts', 'kernel',
    ];

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;
    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $cacheType;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->cacheType = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->policyReader()->_resetState();
    }

    protected function tearDown(): void
    {
        $change = $this->objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);
        $change->flush();
        $this->policyReader()->_resetState();
        $this->cacheType->restore();
    }

    public function testTheDefaultStoresDocumentCarriesItsPolicyAndAddresses(): void
    {
        $storeId = $this->storeId('default');
        $document = $this->document($storeId);
        $policy = $this->policyReader()->forStore($storeId);

        self::assertSame(1, $document['v']);
        self::assertSame($policy->getModel()->value, $document['model']);
        self::assertSame($policy->getRevision(), $document['revision']);
        self::assertSame($policy->getLifetime(), $document['lifetime']);
        self::assertSame($policy->getHash(), $document['policyHash']);
        self::assertSame($policy->getCodes(), array_column($this->list($document['categories']), 'code'));
        self::assertStringEndsWith(
            '/rest/default/V1/cookie-consent/decisions',
            $this->text($document, 'endpoints', 'decisions')
        );
        self::assertStringEndsWith(
            '/rest/default/V1/cookie-consent/observations',
            $this->text($document, 'endpoints', 'observations')
        );
        self::assertStringEndsWith(
            '/cookie-consent/ui/declaration',
            $this->text($document, 'endpoints', 'declaration')
        );
        self::assertSame('hryvinskyi_cookie_consent', $this->text($document, 'cookie', 'name'));
        self::assertSame('Lax', $this->text($document, 'cookie', 'sameSite'));
    }

    public function testTheUiAddressesAreTheAssetRepositorysStaticAddresses(): void
    {
        $document = $this->document($this->storeId('default'));
        $ui = $this->list($document['ui']);
        $modules = $this->list($ui['modules']);

        self::assertSame(['banner', 'preferences', 'declaration', 'embed', 'trigger'], array_keys($modules));
        foreach ($modules as $name => $address) {
            self::assertIsString($address);
            self::assertMatchesRegularExpression(
                '#/static/(version\d+/)?frontend/[^/]+/[^/]+/[a-z]{2}_[A-Z]{2}/Hryvinskyi_CookieConsent/js/ui/'
                . $name . '(\.min)?\.js$#',
                $address
            );
        }
        self::assertIsString($ui['styles']);
        self::assertStringContainsString('/Hryvinskyi_CookieConsent/css/cookie-consent', $ui['styles']);
    }

    public function testTheOptionsAreTheBannersAndNoSlicesArePrintedAsAnObject(): void
    {
        $declared = $this->pool()->parts();
        $items = [];
        foreach (self::REQUIRED as $index => $code) {
            $items[$code] = ['part' => $declared[$code], 'sortOrder' => $index];
        }
        $pool = $this->objectManager->create(PartPool::class, ['parts' => $items]);
        $activeParts = $this->objectManager->create(ActiveParts::class, ['pool' => $pool]);
        $settings = $this->objectManager->create(SettingsDocument::class, ['activeParts' => $activeParts]);
        self::assertInstanceOf(SettingsDocument::class, $settings);

        $json = $settings->forStore($this->storeId('default'));

        self::assertStringEndsWith('"parts":{}}', $json);
        $document = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        self::assertIsArray($document);
        $options = $this->list($this->list($document['ui'] ?? null)['options'] ?? null);
        self::assertSame(self::OPTION_KEYS, array_keys($options));
        self::assertSame('We use cookies', $options['textTitle']);
        self::assertSame(900, $options['zIndex']);
    }

    public function testAnOrdinaryRequestsDocumentSaysTheLogIsOffItIsNoTestAndTheTriggerFloats(): void
    {
        $document = $this->document($this->storeId('default'));

        self::assertFalse($document['log']);
        self::assertFalse($document['test']);
        self::assertSame('float', $this->text($document, 'ui', 'trigger'));
        self::assertSame(
            ['v', 'model', 'revision', 'lifetime', 'policyHash', 'privacySignal', 'reloadOnWithdraw', 'log', 'test',
                'categories', 'cookie', 'endpoints', 'ui', 'parts'],
            array_keys($document)
        );
        self::assertSame(['modules', 'styles', 'trigger', 'options'], array_keys($this->list($document['ui'])));
    }

    #[Config(DeveloperSettings::XML_PATH_CONSOLE_LOG, '1')]
    #[Config(BannerSettings::XML_PATH_TRIGGER, 'footer', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheDocumentCarriesTheConsoleLogAndTheStoresTriggerSettings(): void
    {
        $document = $this->document($this->storeId('default'));

        self::assertTrue($document['log']);
        self::assertSame('footer', $this->text($document, 'ui', 'trigger'));
    }

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config(ConsentSettings::XML_PATH_MODEL, 'opt_out', ScopeInterface::SCOPE_STORE, self::SECOND_STORE)]
    #[Config(ConsentSettings::XML_PATH_PRIVACY_SIGNAL, '0', ScopeInterface::SCOPE_STORE, self::SECOND_STORE)]
    public function testASecondStoreViewsDocumentCarriesThatStoresAddressesAndPolicy(): void
    {
        $storeId = $this->storeId(self::SECOND_STORE);
        $document = $this->document($storeId);
        $default = $this->document($this->storeId('default'));

        self::assertSame('opt_out', $document['model']);
        self::assertFalse($document['privacySignal']);
        self::assertSame($this->policyReader()->forStore($storeId)->getHash(), $document['policyHash']);
        self::assertNotSame($default['policyHash'], $document['policyHash']);
        self::assertStringEndsWith(
            '/rest/' . self::SECOND_STORE . '/V1/cookie-consent/decisions',
            $this->text($document, 'endpoints', 'decisions')
        );
        self::assertStringEndsWith(
            '/rest/' . self::SECOND_STORE . '/V1/cookie-consent/observations',
            $this->text($document, 'endpoints', 'observations')
        );
    }

    public function testTheExternalScriptsAddressCarriesTheVersionAndTheFingerprint(): void
    {
        $addresses = $this->objectManager->get(RuntimeAddressesInterface::class);
        self::assertInstanceOf(RuntimeAddressesInterface::class, $addresses);

        self::assertMatchesRegularExpression(
            '#/cookie-consent/runtime/script/v/[^/]+/h/0123456789abcdef$#',
            $addresses->script($this->storeId('default'), '0123456789abcdef')
        );
    }

    /**
     * The decoded document of a store
     *
     * @param int $storeId
     * @return array<array-key, mixed>
     */
    private function document(int $storeId): array
    {
        $decoded = json_decode($this->settings()->forStore($storeId), true, 64, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }

    /**
     * @param mixed $value
     * @return array<array-key, mixed>
     */
    private function list(mixed $value): array
    {
        self::assertIsArray($value);

        return $value;
    }

    /**
     * A text two keys down the document
     *
     * @param array<array-key, mixed> $document
     * @param string $section
     * @param string $key
     * @return string
     */
    private function text(array $document, string $section, string $key): string
    {
        $value = $this->list($document[$section] ?? null)[$key] ?? null;
        self::assertIsString($value);

        return $value;
    }

    private function pool(): PartPoolInterface
    {
        $pool = $this->objectManager->get(PartPoolInterface::class);
        self::assertInstanceOf(PartPoolInterface::class, $pool);

        return $pool;
    }

    private function settings(): SettingsDocumentInterface
    {
        $settings = $this->objectManager->get(SettingsDocumentInterface::class);
        self::assertInstanceOf(SettingsDocumentInterface::class, $settings);

        return $settings;
    }

    private function policyReader(): StorefrontPolicy
    {
        $reader = $this->objectManager->get(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicy::class, $reader);

        return $reader;
    }

    private function storeId(string $code): int
    {
        $storeManager = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getStore($code)->getId();
    }
}
