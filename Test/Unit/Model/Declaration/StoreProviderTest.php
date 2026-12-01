<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\Config\DeclarationSettings;
use Hryvinskyi\CookieConsent\Model\Declaration\StoreProvider;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontStoresFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Store\Fake\StoreFactsFake;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The store is named by the store view's declaration setting, else the store's name, else the view's name; a
 * setting the provider rules refuse counts as none, and only the store's own name is stored as the store
 */
class StoreProviderTest extends TestCase
{
    private const STORE = 3;

    /**
     * @return array<string, array{0: mixed, 1: string|null, 2: string|null, 3: string}>
     */
    public static function names(): array
    {
        return [
            'the setting, trimmed' => ['  Auraglow LED  ', 'Auraglow Ltd', 'English', 'Auraglow LED'],
            'no setting: the store name' => [null, 'Auraglow Ltd', 'English', 'Auraglow Ltd'],
            'an empty setting: the store name' => ['   ', 'Auraglow Ltd', 'English', 'Auraglow Ltd'],
            'a setting of 101 characters: the store name' => [str_repeat('n', 101), 'Auraglow Ltd', 'English',
                'Auraglow Ltd'],
            'a setting of 100 multibyte characters' => [str_repeat('ü', 100), 'Auraglow Ltd', 'English',
                str_repeat('ü', 100)],
            'a setting with a control character: the store name' => ["Aura\nglow", 'Auraglow Ltd', 'English',
                'Auraglow Ltd'],
            'a setting that is not UTF-8: the store name' => ["Aura\xFF", 'Auraglow Ltd', 'English', 'Auraglow Ltd'],
            'no store name: the view name' => [null, null, 'English', 'English'],
            'no name at all' => [null, null, null, ''],
        ];
    }

    #[DataProvider('names')]
    public function testTheStoreIsNamedByTheFirstNameThereIs(
        mixed $setting,
        ?string $storeName,
        ?string $viewName,
        string $expected
    ): void {
        $config = new ScopeConfigFake([DeclarationSettings::XML_PATH_STORE_PROVIDER => $setting]);
        $provider = new StoreProvider(
            new DeclarationSettings($config),
            new StoreFactsFake(self::STORE, $storeName, $viewName),
            new StorefrontStoresFake([self::STORE], self::STORE)
        );

        self::assertSame($expected, $provider->name(self::STORE));
        self::assertSame(
            [DeclarationSettings::XML_PATH_STORE_PROVIDER, ScopeInterface::SCOPE_STORE, self::STORE],
            $config->reads[0]
        );
    }

    public function testTheDefaultScopeGoesByTheStoreViewTheDefaultStorefrontOpensOn(): void
    {
        $config = new ScopeConfigFake([DeclarationSettings::XML_PATH_STORE_PROVIDER => null]);
        $named = new StoreProvider(
            new DeclarationSettings($config),
            new StoreFactsFake(self::STORE, 'Auraglow', 'English'),
            new StorefrontStoresFake([self::STORE], self::STORE)
        );
        $none = new StoreProvider(
            new DeclarationSettings($config),
            new StoreFactsFake(0, 'Default', 'Admin'),
            new StorefrontStoresFake([], null)
        );

        self::assertSame('Auraglow', $named->name(0));
        self::assertSame(
            [DeclarationSettings::XML_PATH_STORE_PROVIDER, ScopeInterface::SCOPE_STORE, self::STORE],
            $config->reads[0]
        );
        self::assertSame('', $none->name(0), 'the admin store\'s own names are never used');
    }

    public function testThePersonReadsTheStoresNameForTheStoreAndAnyOtherProviderAsItIs(): void
    {
        $provider = $this->provider('Auraglow');

        self::assertSame('Auraglow', $provider->shown(TrackerInterface::PROVIDER_STORE, self::STORE));
        self::assertSame('Google', $provider->shown('Google', self::STORE));
        self::assertSame('', $provider->shown('', self::STORE));
    }

    public function testOnlyTheStoresOwnNameIsStoredAsTheStore(): void
    {
        $provider = $this->provider('Auraglow');

        self::assertSame(TrackerInterface::PROVIDER_STORE, $provider->stored('Auraglow', self::STORE));
        self::assertSame('auraglow', $provider->stored('auraglow', self::STORE));
        self::assertSame('Google', $provider->stored('Google', self::STORE));
        self::assertSame('', $this->provider(null)->stored('', self::STORE));
    }

    private function provider(?string $setting): StoreProvider
    {
        return new StoreProvider(
            new DeclarationSettings(new ScopeConfigFake([DeclarationSettings::XML_PATH_STORE_PROVIDER => $setting])),
            new StoreFactsFake(self::STORE, null, null),
            new StorefrontStoresFake([self::STORE], self::STORE)
        );
    }
}
