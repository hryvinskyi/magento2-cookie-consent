<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config;

use Hryvinskyi\CookieConsent\Model\Config\VisitSettings;
use Hryvinskyi\CookieConsent\Model\Config\StoredWholeNumber;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Counting is off unless switched on, and a limit outside its range — or not a whole number — reads as its default
 */
class VisitSettingsTest extends TestCase
{
    public function testCountingIsOffWhenNothingIsStored(): void
    {
        self::assertFalse((self::settings(new ScopeConfigFake()))->isCounting());
    }

    public function testCountingIsReadFromTheDefaultScope(): void
    {
        $config = new ScopeConfigFake([VisitSettings::XML_PATH_COUNT_VISITS => '1']);

        self::assertTrue((self::settings($config))->isCounting());
        self::assertSame([[VisitSettings::XML_PATH_COUNT_VISITS, 'default', null]], $config->reads);
    }

    public function testCountingSwitchedOffIsOff(): void
    {
        self::assertFalse(
            (self::settings(new ScopeConfigFake([VisitSettings::XML_PATH_COUNT_VISITS => '0'])))->isCounting()
        );
    }

    /**
     * @return array<string, array{mixed, int}>
     */
    public static function clientLimits(): array
    {
        return [
            'nothing stored' => [null, 6],
            'zero, no limit' => ['0', 0],
            'a stored number' => ['12', 12],
            'padded' => [' 12 ', 12],
            'an integer' => [30, 30],
            'the largest' => ['1000', 1000],
            'one above the largest' => ['1001', 6],
            'negative' => ['-1', 6],
            'a fraction' => ['2.5', 6],
            'a word' => ['many', 6],
            'empty' => ['', 6],
            'a float' => [3.0, 6],
            'a long string of digits' => ['0000001', 6],
        ];
    }

    #[DataProvider('clientLimits')]
    public function testTheClientLimitIsAWholeNumberUpToAThousandOrItsDefault(mixed $stored, int $read): void
    {
        $config = new ScopeConfigFake([VisitSettings::XML_PATH_CLIENT_LIMIT => $stored]);

        self::assertSame($read, (self::settings($config))->getClientLimitPerMinute());
    }

    /**
     * @return array<string, array{mixed, int}>
     */
    public static function storeLimits(): array
    {
        return [
            'nothing stored' => [null, 600],
            'zero, no limit' => ['0', 0],
            'a stored number' => ['2400', 2400],
            'the largest' => ['100000', 100000],
            'one above the largest' => ['100001', 600],
            'negative' => ['-5', 600],
            'a word' => ['lots', 600],
        ];
    }

    #[DataProvider('storeLimits')]
    public function testTheStoreLimitIsAWholeNumberUpToAHundredThousandOrItsDefault(mixed $stored, int $read): void
    {
        $config = new ScopeConfigFake([VisitSettings::XML_PATH_STORE_LIMIT => $stored]);

        self::assertSame($read, (self::settings($config))->getStoreLimitPerMinute());
    }

    /**
     * The settings over the configuration, its whole numbers read by the real reader
     *
     * @param ScopeConfigFake $config
     * @return VisitSettings
     */
    private static function settings(ScopeConfigFake $config): VisitSettings
    {
        return new VisitSettings($config, new StoredWholeNumber($config));
    }
}
