<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Runtime\Optional;

use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\RuntimeScriptInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\NativeSignalSettings;
use Hryvinskyi\CookieConsent\Model\Runtime\NativeRestrictionPart;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPoolInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAssembler;
use Hryvinskyi\CookieConsent\Model\Runtime\SettingsDocumentInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The native signal through the real container and the real part file: its place in the pool, that it is on the
 * page only while this module is on and the platform's restriction mode is on, and the slice a store prints from
 * the platform's own settings and the store's policy
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class NativeRestrictionPartTest extends TestCase
{
    private const STORE = 'default';
    private const MODE = 'web/cookie/cookie_restriction';
    private const LIFETIME = 'web/cookie/cookie_restriction_lifetime';
    private const CATEGORIES = NativeSignalSettings::XML_PATH_CATEGORIES;
    private const CORE_PARTS = ['config', 'consent', 'logger', 'clock', 'id', 'cookie-jar', 'page', 'signals',
        'pending-receipts', 'kernel', 'gates', 'api', 'ui-loader', 'receipt', 'pattern', 'sweep'];

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $cacheType;

    protected function setUp(): void
    {
        $this->cacheType = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->reset();
    }

    protected function tearDown(): void
    {
        $this->reset();
        $this->cacheType->restore();
    }

    public function testItIsInThePoolAfterEveryCorePartWithItsFile(): void
    {
        $parts = $this->get(PartPoolInterface::class)->parts();
        $codes = array_keys($parts);

        self::assertContains('signal-native', $codes);
        self::assertInstanceOf(NativeRestrictionPart::class, $parts['signal-native']);
        self::assertSame('Hryvinskyi_CookieConsent::js/runtime/signal-native.js', $parts['signal-native']->getFileId());
        foreach (self::CORE_PARTS as $core) {
            self::assertLessThan(
                array_search('signal-native', $codes, true),
                array_search($core, $codes, true),
                'The core part ' . $core . ' comes before the native signal.'
            );
        }
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(self::MODE, '0', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testWithThePlatformsModeOffItIsInactiveAndNothingOfItIsPrinted(): void
    {
        $storeId = $this->storeId();

        $script = $this->get(RuntimeScriptInterface::class)->forStore($storeId);

        self::assertFalse($this->part()->isActive($storeId));
        self::assertArrayNotHasKey('signal-native', $this->parts($storeId));
        self::assertStringNotContainsString("parts['signal-native']=", $script);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(self::MODE, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testWithTheModuleOffItIsInactive(): void
    {
        self::assertFalse($this->part()->isActive($this->storeId()));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(self::MODE, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testWithBothOnThePageCarriesTheScriptAndTheSliceOfTheStoresSettings(): void
    {
        $storeId = $this->storeId();
        $policy = $this->get(StorefrontPolicyInterface::class)->forStore($storeId);
        $optional = array_values(array_diff($policy->getCodes(), [$policy->getEssentialCode()]));
        $website = (int) $this->get(StoreManagerInterface::class)->getStore($storeId)->getWebsiteId();

        self::assertTrue($this->part()->isActive($storeId));
        self::assertStringContainsString(
            "parts['signal-native']=",
            $this->get(RuntimeScriptInterface::class)->forStore($storeId)
        );
        $slice = $this->parts($storeId)['signal-native'] ?? null;
        self::assertIsArray($slice);
        self::assertSame(
            ['name', 'websiteId', 'lifetime', 'path', 'domain', 'secure', 'sameSite', 'required'],
            array_keys($slice)
        );
        self::assertSame('user_allowed_save_cookie', $slice['name']);
        self::assertSame($website, $slice['websiteId']);
        self::assertSame(31536000, $slice['lifetime']);
        self::assertIsString($slice['path']);
        self::assertStringStartsWith('/', $slice['path']);
        self::assertIsString($slice['domain']);
        self::assertIsBool($slice['secure']);
        self::assertSame('Lax', $slice['sameSite']);
        self::assertSame($optional, $slice['required']);
        self::assertNotContains($policy->getEssentialCode(), $slice['required']);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(self::MODE, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(self::CATEGORIES, 'statistics,marketing', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testTheChosenCategoriesAreTheRequiredOnes(): void
    {
        $slice = $this->parts($this->storeId())['signal-native'] ?? null;

        self::assertIsArray($slice);
        self::assertSame(['statistics', 'marketing'], $slice['required']);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(self::MODE, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(self::CATEGORIES, 'retired', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testAChosenCodeTheStoreNoLongerHasStaysRequiredSoTheCookieIsNeverSet(): void
    {
        $slice = $this->parts($this->storeId())['signal-native'] ?? null;

        self::assertIsArray($slice);
        self::assertSame(['retired'], $slice['required']);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(self::MODE, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(self::LIFETIME, '600', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testTheLifetimeIsThePlatformsRestrictionLifetime(): void
    {
        $slice = $this->parts($this->storeId())['signal-native'] ?? null;

        self::assertIsArray($slice);
        self::assertSame(600, $slice['lifetime']);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(self::MODE, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(self::LIFETIME, 'a year', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testALifetimeThatIsNotANumberPrintsTheShippedOne(): void
    {
        $slice = $this->parts($this->storeId())['signal-native'] ?? null;

        self::assertIsArray($slice);
        self::assertSame(31536000, $slice['lifetime']);
    }

    private function part(): NativeRestrictionPart
    {
        $part = $this->get(PartPoolInterface::class)->parts()['signal-native'] ?? null;
        self::assertInstanceOf(NativeRestrictionPart::class, $part);

        return $part;
    }

    /**
     * The part slices of the store's settings document
     *
     * @param int $storeId
     * @return array<array-key, mixed>
     */
    private function parts(int $storeId): array
    {
        $document = json_decode(
            $this->get(SettingsDocumentInterface::class)->forStore($storeId),
            true,
            64,
            JSON_THROW_ON_ERROR
        );
        self::assertIsArray($document);
        self::assertIsArray($document['parts'] ?? null);

        return $document['parts'];
    }

    private function reset(): void
    {
        $change = $this->get(PolicyChangeInterface::class);
        $change->announce();
        $change->flush();
        $assembler = $this->get(RuntimeScriptInterface::class);
        self::assertInstanceOf(RuntimeAssembler::class, $assembler);
        $assembler->_resetState();
    }

    private function storeId(): int
    {
        return (int) $this->get(StoreManagerInterface::class)->getStore(self::STORE)->getId();
    }

    /**
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function get(string $type): object
    {
        $instance = Bootstrap::getObjectManager()->get($type);
        self::assertInstanceOf($type, $instance);

        return $instance;
    }
}
