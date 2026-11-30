<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config;

use Hryvinskyi\CookieConsent\Model\Client\AddressMode;
use Hryvinskyi\CookieConsent\Model\Config\LifetimeRange;
use Hryvinskyi\CookieConsent\Model\Config\RecordSettings;
use Hryvinskyi\CookieConsent\Model\Config\Source\AddressModes;
use Hryvinskyi\CookieConsent\Model\Config\StoredWholeNumber;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The record settings are read for the store view asked, the retention for the whole installation, and a value
 * outside its range reads as the default
 */
class RecordSettingsTest extends TestCase
{
    public function testTheShippedDefaultsReadAsShipped(): void
    {
        $settings = self::settings(new ScopeConfigFake([
            RecordSettings::XML_PATH_ADDRESS_MODE => 'anonymised',
            RecordSettings::XML_PATH_CLIENT_LIMIT => '10',
            RecordSettings::XML_PATH_STORE_LIMIT => '300',
        ]));

        self::assertSame(AddressMode::Anonymised, $settings->getAddressMode(1));
        self::assertSame(10, $settings->getClientLimitPerMinute(1));
        self::assertSame(300, $settings->getStoreLimitPerMinute(1));
    }

    public function testNothingConfiguredReadsAsTheDefaults(): void
    {
        $settings = self::settings(new ScopeConfigFake());

        self::assertSame(AddressMode::Anonymised, $settings->getAddressMode(1));
        self::assertSame(10, $settings->getClientLimitPerMinute(1));
        self::assertSame(300, $settings->getStoreLimitPerMinute(1));
    }

    public function testEveryValueIsReadForTheStoreViewAsked(): void
    {
        $config = new ScopeConfigFake();
        $settings = self::settings($config);

        $settings->getAddressMode(7);
        $settings->getClientLimitPerMinute(7);
        $settings->getStoreLimitPerMinute(7);

        self::assertSame(
            [
                [RecordSettings::XML_PATH_ADDRESS_MODE, ScopeInterface::SCOPE_STORE, 7],
                [RecordSettings::XML_PATH_CLIENT_LIMIT, ScopeInterface::SCOPE_STORE, 7],
                [RecordSettings::XML_PATH_STORE_LIMIT, ScopeInterface::SCOPE_STORE, 7],
            ],
            $config->reads
        );
    }

    public function testKeepingNoAddressIsReadAsSuch(): void
    {
        $settings = self::settings(new ScopeConfigFake([RecordSettings::XML_PATH_ADDRESS_MODE => ' nothing ']));

        self::assertSame(AddressMode::Nothing, $settings->getAddressMode(1));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function unknownAddressModes(): array
    {
        return [
            'a full address, which no mode keeps' => ['full'],
            'upper case' => ['NOTHING'],
            'empty' => [''],
            'a number' => [1],
            'an array' => [['nothing']],
        ];
    }

    #[DataProvider('unknownAddressModes')]
    public function testAnUnknownAddressModeReadsAsAnonymised(mixed $value): void
    {
        $settings = self::settings(new ScopeConfigFake([RecordSettings::XML_PATH_ADDRESS_MODE => $value]));

        self::assertSame(AddressMode::Anonymised, $settings->getAddressMode(1));
    }

    /**
     * @return array<string, array{mixed, int}>
     */
    public static function clientLimits(): array
    {
        return [
            'zero, no limit' => ['0', 0],
            'the highest' => ['1000', 1000],
            'an integer' => [25, 25],
            'with spaces' => [' 25 ', 25],
            'one over the highest' => ['1001', 10],
            'negative' => ['-1', 10],
            'a negative integer' => [-1, 10],
            'a fraction' => ['2.5', 10],
            'a float' => [2.5, 10],
            'text' => ['many', 10],
            'empty' => ['', 10],
            'a huge number' => ['99999999999999999999', 10],
            'a boolean' => [true, 10],
        ];
    }

    #[DataProvider('clientLimits')]
    public function testAClientLimitOutsideItsRangeReadsAsItsDefault(mixed $value, int $expected): void
    {
        $settings = self::settings(new ScopeConfigFake([RecordSettings::XML_PATH_CLIENT_LIMIT => $value]));

        self::assertSame($expected, $settings->getClientLimitPerMinute(1));
    }

    /**
     * @return array<string, array{mixed, int}>
     */
    public static function storeLimits(): array
    {
        return [
            'zero, no limit' => ['0', 0],
            'the highest' => ['100000', 100000],
            'one over the highest' => ['100001', 300],
            'negative' => ['-5', 300],
            'a fraction' => ['10.0', 300],
            'text' => ['lots', 300],
            'empty' => ['', 300],
            'null' => [null, 300],
        ];
    }

    #[DataProvider('storeLimits')]
    public function testAStoreLimitOutsideItsRangeReadsAsItsDefault(mixed $value, int $expected): void
    {
        $settings = self::settings(new ScopeConfigFake([RecordSettings::XML_PATH_STORE_LIMIT => $value]));

        self::assertSame($expected, $settings->getStoreLimitPerMinute(1));
    }

    /**
     * @return array<string, array{mixed, int}>
     */
    public static function retentions(): array
    {
        return [
            'the floor, the longest a consent lives' => ['400', 400],
            'the highest' => ['3650', 3650],
            'the shipped default' => ['1095', 1095],
            'an integer' => [730, 730],
            'with spaces' => [' 500 ', 500],
            'one under the floor' => ['399', 1095],
            'far under the floor' => ['30', 1095],
            'zero' => ['0', 1095],
            'one over the highest' => ['3651', 1095],
            'negative' => ['-400', 1095],
            'a fraction' => ['400.5', 1095],
            'text' => ['forever', 1095],
            'empty' => ['', 1095],
            'nothing' => [null, 1095],
            'a boolean' => [true, 1095],
        ];
    }

    #[DataProvider('retentions')]
    public function testARetentionOutsideItsBoundsReadsAsTheDefaultNeverAsLess(mixed $value, int $expected): void
    {
        $settings = self::settings(new ScopeConfigFake([RecordSettings::XML_PATH_RETENTION_DAYS => $value]));

        self::assertSame($expected, $settings->getRetentionDays());
    }

    public function testTheRetentionIsReadForTheWholeInstallation(): void
    {
        $config = new ScopeConfigFake([RecordSettings::XML_PATH_RETENTION_DAYS => '800']);
        $settings = self::settings($config);

        self::assertSame(800, $settings->getRetentionDays());
        self::assertSame(
            [[RecordSettings::XML_PATH_RETENTION_DAYS, ScopeConfigInterface::SCOPE_TYPE_DEFAULT, null]],
            $config->reads
        );
    }

    public function testNoStoredValueReadsAsShorterThanTheLongestLifetimeAConsentCanHave(): void
    {
        for ($days = 0; $days <= LifetimeRange::MAX_DAYS; $days++) {
            $settings = self::settings(
                new ScopeConfigFake([RecordSettings::XML_PATH_RETENTION_DAYS => (string) $days])
            );

            self::assertGreaterThanOrEqual(LifetimeRange::MAX_DAYS, $settings->getRetentionDays());
        }
    }

    public function testTheAddressModesAreOfferedByTheirValues(): void
    {
        $values = array_column((new AddressModes())->toOptionArray(), 'value');

        self::assertSame(['anonymised', 'nothing'], $values);
    }

    /**
     * The settings over the configuration, its whole numbers read by the real reader
     *
     * @param ScopeConfigFake $config
     * @return RecordSettings
     */
    private static function settings(ScopeConfigFake $config): RecordSettings
    {
        return new RecordSettings($config, new StoredWholeNumber($config));
    }
}
