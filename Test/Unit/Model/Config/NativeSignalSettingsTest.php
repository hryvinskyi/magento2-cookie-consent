<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config;

use Hryvinskyi\CookieConsent\Model\Config\NativeSignalSettings;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The native signal's settings are read for a store view, the platform's two as the platform reads them, and a
 * value no form checked reads as a safe one
 */
class NativeSignalSettingsTest extends TestCase
{
    public function testEverySettingIsReadForTheStoreView(): void
    {
        $config = new ScopeConfigFake([
            'web/cookie/cookie_restriction' => '1',
            'web/cookie/cookie_restriction_lifetime' => '600',
            'hryvinskyi_cookie_consent/signals/native_categories' => 'statistics',
        ]);
        $settings = new NativeSignalSettings($config);

        self::assertTrue($settings->isRestrictionModeOn(4));
        self::assertSame(600, $settings->getRestrictionLifetime(4));
        self::assertSame(['statistics'], $settings->getCategoryCodes(4));
        self::assertCount(3, $config->reads);
        foreach ($config->reads as [, $scope, $code]) {
            self::assertSame(ScopeInterface::SCOPE_STORE, $scope);
            self::assertSame(4, $code);
        }
    }

    public function testNothingStoredReadsAsModeOffTheShippedLifetimeAndNoCategory(): void
    {
        $settings = new NativeSignalSettings(new ScopeConfigFake());

        self::assertFalse($settings->isRestrictionModeOn(1));
        self::assertSame(31536000, $settings->getRestrictionLifetime(1));
        self::assertSame([], $settings->getCategoryCodes(1));
    }

    public function testTheModeIsReadWithTheStoreScopeOfTheScopeConfigContract(): void
    {
        $config = new ScopeConfigFake(['web/cookie/cookie_restriction' => '0']);

        self::assertFalse((new NativeSignalSettings($config))->isRestrictionModeOn(2));
        self::assertSame(
            ['web/cookie/cookie_restriction', ScopeInterface::SCOPE_STORE, 2],
            $config->reads[0]
        );
        self::assertNotSame(ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $config->reads[0][1]);
    }

    /**
     * @return array<string, array{mixed, int}>
     */
    public static function lifetimes(): array
    {
        $default = 31536000;

        return [
            'a number as text' => ['86400', 86400],
            'a number as text with spaces' => [' 86400 ', 86400],
            'an integer' => [3600, 3600],
            'one second' => ['1', 1],
            'the largest the script reads exactly' => ['9007199254740991', 9007199254740991],
            'one above it' => ['9007199254740992', $default],
            'too many digits for an integer' => ['99999999999999999999', $default],
            'zero' => ['0', $default],
            'a negative number' => ['-5', $default],
            'a fraction' => ['1.5', $default],
            'a float' => [3600.0, $default],
            'leading zeros' => ['0600', $default],
            'words' => ['a year', $default],
            'nothing' => [null, $default],
            'an empty text' => ['', $default],
            'an array' => [['600'], $default],
        ];
    }

    #[DataProvider('lifetimes')]
    public function testALifetimeThatIsNotAPositiveWholeNumberReadsAsTheDefault(mixed $stored, int $expected): void
    {
        $settings = new NativeSignalSettings(
            new ScopeConfigFake(['web/cookie/cookie_restriction_lifetime' => $stored])
        );

        self::assertSame($expected, $settings->getRestrictionLifetime(1));
    }

    /**
     * @return array<string, array{mixed, list<string>}>
     */
    public static function categories(): array
    {
        return [
            'one code' => ['marketing', ['marketing']],
            'several in the stored order' => [
                'statistics,marketing,preferences',
                ['statistics', 'marketing', 'preferences'],
            ],
            'spaces and empty items' => [' statistics , ,marketing,', ['statistics', 'marketing']],
            'a repeated code once' => ['marketing,statistics,marketing', ['marketing', 'statistics']],
            'a code the store no longer has' => ['retired', ['retired']],
            'a list' => [['statistics', 'marketing', 7, ''], ['statistics', 'marketing']],
            'an empty text' => ['', []],
            'nothing' => [null, []],
            'a number' => [5, []],
        ];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('categories')]
    public function testTheChosenCodesAreTheStoredOnesTrimmedAndEachOnce(mixed $stored, array $expected): void
    {
        $settings = new NativeSignalSettings(
            new ScopeConfigFake(['hryvinskyi_cookie_consent/signals/native_categories' => $stored])
        );

        self::assertSame($expected, $settings->getCategoryCodes(1));
    }
}
