<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional;

use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Config\NativeSignalSettings;
use Hryvinskyi\CookieConsent\Model\Runtime\Native\PlatformCookie;
use Hryvinskyi\CookieConsent\Model\Runtime\NativeRestrictionPart;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontPolicyFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional\Fake\NativeSignalSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional\Fake\PlatformCookieFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use Magento\Framework\Session\Config\ConfigInterface;
use Magento\Framework\Validator\Ip;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The native signal is on the page of a store that uses this module while the platform's restriction mode is on,
 * with the platform's own cookie spelling and the categories that must all be allowed as its slice
 */
class NativeRestrictionPartTest extends TestCase
{
    public function testItIsTheNativeSignalFileOfThisModule(): void
    {
        $part = $this->part();

        self::assertSame('signal-native', $part->getCode());
        self::assertSame('Hryvinskyi_CookieConsent::js/runtime/signal-native.js', $part->getFileId());
    }

    public function testTheSliceBuiltFromTheFixturesSettingsIsTheFixturesSlice(): void
    {
        $native = Vectors::map(Vectors::load('slices')['native'] ?? null, 'native');
        $settings = Vectors::map($native['settings'] ?? null, 'native.settings');
        $config = new ScopeConfigFake([
            'web/cookie/cookie_restriction' => Vectors::bool($settings, 'restrictionMode') ? '1' : '0',
            'web/cookie/cookie_restriction_lifetime' => Vectors::string($settings, 'lifetime'),
            NativeSignalSettings::XML_PATH_CATEGORIES => Vectors::string($settings, 'chosen'),
        ]);
        $session = $this->createStub(ConfigInterface::class);
        $session->method('getCookiePath')->willReturn(Vectors::string($settings, 'sessionPath'));
        $session->method('getCookieDomain')->willReturn(Vectors::string($settings, 'sessionDomain'));
        $session->method('getCookieSecure')->willReturn(Vectors::bool($settings, 'sessionSecure'));
        $store = $this->createStub(StoreInterface::class);
        $store->method('getWebsiteId')->willReturn(Vectors::int($settings, 'websiteId'));
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($store);
        $part = new NativeRestrictionPart(
            new ConsentActivityFake(new ConsentSettingsFake(Vectors::bool($settings, 'enabled'))),
            new NativeSignalSettings($config),
            new StorefrontPolicyFake($this->policy(Vectors::map($native['policy'] ?? null, 'native.policy'))),
            new PlatformCookie($session, new Ip(), $stores)
        );

        self::assertTrue($part->isActive(3));
        self::assertSame(Vectors::map($native['slice'] ?? null, 'native.slice'), $part->config(3));
    }

    public function testTheSliceIsNothingButTheEightFieldsOfTheStoresSettings(): void
    {
        $slice = $this->part(
            settings: new NativeSignalSettingsFake(lifetime: 600),
            cookie: new PlatformCookieFake('/shop', '', false, 4)
        )->config(1);

        self::assertSame(
            [
                'name' => 'user_allowed_save_cookie',
                'websiteId' => 4,
                'lifetime' => 600,
                'path' => '/shop',
                'domain' => '',
                'secure' => false,
                'sameSite' => 'Lax',
                'required' => ['preferences', 'statistics', 'marketing'],
            ],
            $slice
        );
    }

    public function testWithNoCategoryChosenEveryNonEssentialCategoryOfThePolicyIsRequiredInItsOrder(): void
    {
        $policy = $this->policy([
            'model' => 'opt_out',
            'revision' => 2,
            'lifetime' => 3600,
            'categories' => [
                ['code' => 'marketing', 'essential' => false],
                ['code' => 'necessary', 'essential' => true],
                ['code' => 'own_code', 'essential' => false],
            ],
        ]);

        self::assertSame(
            ['marketing', 'own_code'],
            $this->part(policy: $policy)->config(1)['required']
        );
    }

    public function testTheChosenCategoriesAreRequiredAsStoredEvenWhenThePolicyHoldsNoSuchCategory(): void
    {
        $part = $this->part(settings: new NativeSignalSettingsFake(codes: ['statistics', 'retired']));

        self::assertTrue($part->isActive(1));
        self::assertSame(['statistics', 'retired'], $part->config(1)['required']);
    }

    public function testTheChosenCategoriesAreNotReadFromThePolicy(): void
    {
        $policies = new StorefrontPolicyFake($this->fixturePolicy());

        $part = new NativeRestrictionPart(
            new ConsentActivityFake(),
            new NativeSignalSettingsFake(codes: ['marketing']),
            $policies,
            new PlatformCookieFake()
        );

        self::assertTrue($part->isActive(1));
        self::assertSame([], $policies->asked);
    }

    /**
     * @return array<string, array{bool, bool, bool}>
     */
    public static function switches(): array
    {
        return [
            'the module on and the platform mode on' => [true, true, true],
            'the module off' => [false, true, false],
            'the platform mode off' => [true, false, false],
            'both off' => [false, false, false],
        ];
    }

    #[DataProvider('switches')]
    public function testItIsActiveExactlyWhenTheModuleAndThePlatformModeAreOn(
        bool $module,
        bool $platform,
        bool $active
    ): void {
        $part = $this->part(
            consent: new ConsentSettingsFake($module),
            settings: new NativeSignalSettingsFake($platform)
        );

        self::assertSame($active, $part->isActive(1));
    }

    public function testTheModuleSwitchIsReadForTheStoreAsked(): void
    {
        $consent = new ConsentSettingsFake();
        $consent->disabledStores = [2];
        $part = $this->part(consent: $consent);

        self::assertTrue($part->isActive(1));
        self::assertFalse($part->isActive(2));
    }

    public function testAStoreWithNoNonEssentialCategoryHasNoPartAndNoSlice(): void
    {
        $policy = $this->policy([
            'model' => 'opt_in',
            'revision' => 1,
            'lifetime' => 3600,
            'categories' => [['code' => 'necessary', 'essential' => true]],
        ]);
        $part = $this->part(policy: $policy);

        self::assertFalse($part->isActive(1));
        $this->expectException(\UnexpectedValueException::class);

        $part->config(1);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function unwritable(): array
    {
        return [
            'a path without a leading slash' => ['shop', '.shop.example'],
            'a path with a space' => ['/my shop', '.shop.example'],
            'a path with a semicolon' => ['/a;b', '.shop.example'],
            'a path with a line break' => ["/a\n", '.shop.example'],
            'a domain with a port' => ['/', 'shop.example:8080'],
            'a domain with a semicolon' => ['/', '.shop.example;x'],
            'a domain with a space' => ['/', '.shop example'],
            'a domain with a line break' => ['/', ".shop.example\n"],
        ];
    }

    #[DataProvider('unwritable')]
    public function testAPathOrDomainTheBrowsersParserRefusesIsThrownNotPrinted(string $path, string $domain): void
    {
        $part = $this->part(cookie: new PlatformCookieFake($path, $domain));

        $this->expectException(\UnexpectedValueException::class);

        $part->config(1);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function writable(): array
    {
        return [
            'the root and no domain' => ['/', ''],
            'a deep path and a dotted domain' => ['/a/b-c_d~e', '.sub.shop.example'],
            'a domain without a dot' => ['/index.php', 'shop.example'],
            'an address' => ['/', '127.0.0.1'],
        ];
    }

    #[DataProvider('writable')]
    public function testAPathAndDomainTheParserAcceptsArePrintedAsTheyAre(string $path, string $domain): void
    {
        $slice = $this->part(cookie: new PlatformCookieFake($path, $domain))->config(1);

        self::assertSame($path, $slice['path']);
        self::assertSame($domain, $slice['domain']);
    }

    public function testAnUnavailablePolicyIsThrownSoThePartIsLeftOut(): void
    {
        $policies = new class implements StorefrontPolicyInterface {
            public function forStore(int $storeId): PolicyInterface
            {
                throw new PolicyUnavailableException(PolicyUnavailableReason::InvalidPolicy, $storeId);
            }
        };
        $part = new NativeRestrictionPart(
            new ConsentActivityFake(),
            new NativeSignalSettingsFake(),
            $policies,
            new PlatformCookieFake()
        );

        $this->expectException(PolicyUnavailableException::class);

        $part->isActive(5);
    }

    public function testAnOffModuleOrPlatformModeNeverReadsThePolicy(): void
    {
        $policies = new StorefrontPolicyFake($this->fixturePolicy());
        $off = new NativeRestrictionPart(
            new ConsentActivityFake(new ConsentSettingsFake(false)),
            new NativeSignalSettingsFake(),
            $policies,
            new PlatformCookieFake()
        );
        $unrestricted = new NativeRestrictionPart(
            new ConsentActivityFake(),
            new NativeSignalSettingsFake(false),
            $policies,
            new PlatformCookieFake()
        );

        self::assertFalse($off->isActive(1));
        self::assertFalse($unrestricted->isActive(1));
        self::assertSame([], $policies->asked);
    }

    /**
     * A part over the fixture policy, the module on, the platform mode on and no category chosen, unless given
     *
     * @param ConsentSettingsFake|null $consent
     * @param NativeSignalSettingsFake|null $settings
     * @param PlatformCookieFake|null $cookie
     * @param PolicyInterface|null $policy
     * @return NativeRestrictionPart
     */
    private function part(
        ?ConsentSettingsFake $consent = null,
        ?NativeSignalSettingsFake $settings = null,
        ?PlatformCookieFake $cookie = null,
        ?PolicyInterface $policy = null
    ): NativeRestrictionPart {
        return new NativeRestrictionPart(
            new ConsentActivityFake($consent ?? new ConsentSettingsFake()),
            $settings ?? new NativeSignalSettingsFake(),
            new StorefrontPolicyFake($policy ?? $this->fixturePolicy()),
            $cookie ?? new PlatformCookieFake()
        );
    }

    /**
     * The policy of the shared slice fixture's native entry
     *
     * @return PolicyInterface
     */
    private function fixturePolicy(): PolicyInterface
    {
        $native = Vectors::map(Vectors::load('slices')['native'] ?? null, 'native');

        return $this->policy(Vectors::map($native['policy'] ?? null, 'native.policy'));
    }

    /**
     * @param array<mixed> $policy
     * @return PolicyInterface
     */
    private function policy(array $policy): PolicyInterface
    {
        return Vectors::policy($policy, new PolicyFactoryFake(), new PolicyCategoryFactoryFake());
    }
}
