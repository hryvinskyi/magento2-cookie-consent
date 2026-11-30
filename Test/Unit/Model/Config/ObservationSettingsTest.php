<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config;

use Hryvinskyi\CookieConsent\Model\Config\ObservationSettings;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettingsRange;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Whether names are collected is read for a store, the inbox's other settings from the default scope, and a value no
 * form checked reads as the default
 */
class ObservationSettingsTest extends TestCase
{
    public function testCollectingIsReadForTheStoreItIsAskedAbout(): void
    {
        $config = new ScopeConfigFake([ObservationSettings::XML_PATH_ENABLED => '1']);
        $settings = new ObservationSettings($config, new ObservationSettingsRange());

        self::assertTrue($settings->isEnabled(7));
        self::assertSame(
            [[ObservationSettings::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, 7]],
            $config->reads
        );
    }

    public function testTheStoredValuesAreReadFromTheDefaultScope(): void
    {
        $config = new ScopeConfigFake([
            ObservationSettings::XML_PATH_CAP => ' 250 ',
            ObservationSettings::XML_PATH_KEEP_DAYS => 7,
        ]);
        $settings = new ObservationSettings($config, new ObservationSettingsRange());

        self::assertSame(250, $settings->getCap());
        self::assertSame(7, $settings->getKeepDays());
        foreach ($config->reads as [, $scope, $code]) {
            self::assertSame(ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scope);
            self::assertNull($code);
        }
    }

    public function testNothingStoredReadsAsOffAndTheDefaults(): void
    {
        $settings = new ObservationSettings(new ScopeConfigFake(), new ObservationSettingsRange());

        self::assertFalse($settings->isEnabled(1));
        self::assertSame(1000, $settings->getCap());
        self::assertSame(30, $settings->getKeepDays());
    }

    /**
     * @return array<string, array{mixed, int, int}>
     */
    public static function values(): array
    {
        return [
            'the lowest' => ['100', 100, 30],
            'the highest' => ['10000', 10000, 30],
            'below the cap\'s range' => ['99', 1000, 30],
            'above the cap\'s range' => ['10001', 1000, 30],
            'a fraction' => ['150.5', 1000, 30],
            'a negative number' => ['-200', 1000, 30],
            'words' => ['many', 1000, 30],
            'a float' => [500.0, 1000, 30],
            'an array' => [['500'], 1000, 30],
            'leading zeros, too long' => ['000100', 1000, 30],
        ];
    }

    #[DataProvider('values')]
    public function testACapOutsideItsRangeReadsAsTheDefault(mixed $value, int $cap, int $keepDays): void
    {
        $settings = new ObservationSettings(
            new ScopeConfigFake([ObservationSettings::XML_PATH_CAP => $value]),
            new ObservationSettingsRange()
        );

        self::assertSame($cap, $settings->getCap());
        self::assertSame($keepDays, $settings->getKeepDays());
    }

    /**
     * @return array<string, array{mixed, int}>
     */
    public static function keepDays(): array
    {
        return [
            'one day' => ['1', 1],
            'a year' => ['365', 365],
            'zero' => ['0', 30],
            'more than a year' => ['366', 30],
            'empty' => ['', 30],
        ];
    }

    #[DataProvider('keepDays')]
    public function testAKeepOutsideItsRangeReadsAsTheDefault(mixed $value, int $keepDays): void
    {
        $settings = new ObservationSettings(
            new ScopeConfigFake([ObservationSettings::XML_PATH_KEEP_DAYS => $value]),
            new ObservationSettingsRange()
        );

        self::assertSame($keepDays, $settings->getKeepDays());
    }

    public function testTheBrowserReportSettingsAreReadFromTheDefaultScope(): void
    {
        $config = new ScopeConfigFake([
            ObservationSettings::XML_PATH_CLIENT_LIMIT => ' 12 ',
            ObservationSettings::XML_PATH_STORE_LIMIT => '100000',
            ObservationSettings::XML_PATH_SAMPLE => '0.25',
        ]);
        $settings = new ObservationSettings($config, new ObservationSettingsRange());

        self::assertSame(12, $settings->getClientLimitPerMinute());
        self::assertSame(100000, $settings->getStoreLimitPerMinute());
        self::assertSame(0.25, $settings->getSample());
        self::assertCount(3, $config->reads);
        foreach ($config->reads as [, $scope, $code]) {
            self::assertSame(ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scope);
            self::assertNull($code);
        }
    }

    public function testNothingStoredReadsAsTheBrowserReportDefaults(): void
    {
        $settings = new ObservationSettings(new ScopeConfigFake(), new ObservationSettingsRange());

        self::assertSame(6, $settings->getClientLimitPerMinute());
        self::assertSame(120, $settings->getStoreLimitPerMinute());
        self::assertSame(0.1, $settings->getSample());
    }

    /**
     * @return array<string, array{mixed, mixed, int, int}>
     */
    public static function limits(): array
    {
        return [
            'no limit for either' => ['0', '0', 0, 0],
            'the highest of each' => ['1000', '100000', 1000, 100000],
            'above each range' => ['1001', '100001', 6, 120],
            'negative numbers' => ['-1', '-1', 6, 120],
            'fractions' => ['2.5', '2.5', 6, 120],
            'words' => ['many', 'many', 6, 120],
            'empty' => ['', '', 6, 120],
            'leading zeros, short enough' => ['00012', '000300', 12, 300],
            'leading zeros, too long' => ['000012', '0000300', 6, 120],
            'integers' => [7, 300, 7, 300],
        ];
    }

    #[DataProvider('limits')]
    public function testALimitOutsideItsRangeReadsAsItsDefault(
        mixed $client,
        mixed $store,
        int $clientLimit,
        int $storeLimit
    ): void {
        $settings = new ObservationSettings(
            new ScopeConfigFake([
                ObservationSettings::XML_PATH_CLIENT_LIMIT => $client,
                ObservationSettings::XML_PATH_STORE_LIMIT => $store,
            ]),
            new ObservationSettingsRange()
        );

        self::assertSame($clientLimit, $settings->getClientLimitPerMinute());
        self::assertSame($storeLimit, $settings->getStoreLimitPerMinute());
    }

    /**
     * @return array<string, array{mixed, float}>
     */
    public static function samples(): array
    {
        return [
            'none of the sessions' => ['0', 0.0],
            'every session' => ['1', 1.0],
            'a share' => ['0.25', 0.25],
            'a share without its zero, with whitespace' => [' .5 ', 0.5],
            'one with a point' => ['1.0', 1.0],
            'more than every session' => ['1.5', 0.1],
            'a negative share' => ['-0.1', 0.1],
            'an exponent' => ['1e-1', 0.1],
            'a percentage' => ['10%', 0.1],
            'words' => ['some', 0.1],
            'empty' => ['', 0.1],
            'the integer zero' => [0, 0.0],
            'the integer one' => [1, 1.0],
            'a float' => [0.3, 0.3],
            'a float above one' => [2.0, 0.1],
            'not a number' => [NAN, 0.1],
            'an array' => [['0.5'], 0.1],
        ];
    }

    #[DataProvider('samples')]
    public function testASampleThatIsNotANumberFromZeroToOneReadsAsTheDefault(mixed $value, float $sample): void
    {
        $settings = new ObservationSettings(
            new ScopeConfigFake([ObservationSettings::XML_PATH_SAMPLE => $value]),
            new ObservationSettingsRange()
        );

        self::assertSame($sample, $settings->getSample());
    }

    public function testTheBoundsOfASettingTheRangeDoesNotKnowFailLoudly(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new ObservationSettingsRange())->minimum('lifetime');
    }
}
