<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\LifetimeRange;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The settings reader takes each value of the store view, and reads a value no form checked as its default
 */
class ConsentSettingsTest extends TestCase
{
    private const DAY = 86400;

    public function testTheShippedDefaultsReadAsShipped(): void
    {
        $settings = $this->settings([
            ConsentSettings::XML_PATH_ENABLED => '0',
            ConsentSettings::XML_PATH_MODEL => 'opt_in',
            ConsentSettings::XML_PATH_LIFETIME_DAYS => '365',
            ConsentSettings::XML_PATH_PRIVACY_SIGNAL => '1',
            ConsentSettings::XML_PATH_RELOAD_ON_WITHDRAW => '1',
        ]);

        self::assertFalse($settings->isEnabled(1));
        self::assertSame(ConsentModel::OptIn, $settings->getModel(1));
        self::assertSame(365 * self::DAY, $settings->getLifetime(1));
        self::assertTrue($settings->appliesPrivacySignal(1));
        self::assertTrue($settings->reloadsOnWithdraw(1));
    }

    public function testNothingConfiguredReadsAsTheSafeDefaults(): void
    {
        $settings = $this->settings([]);

        self::assertFalse($settings->isEnabled(1));
        self::assertSame(ConsentModel::OptIn, $settings->getModel(1));
        self::assertSame(365 * self::DAY, $settings->getLifetime(1));
        self::assertFalse($settings->appliesPrivacySignal(1));
        self::assertFalse($settings->reloadsOnWithdraw(1));
    }

    public function testEveryValueIsReadForTheStoreViewAsked(): void
    {
        $config = new ScopeConfigFake([ConsentSettings::XML_PATH_MODEL => 'notice']);
        $settings = new ConsentSettings($config, new LifetimeRange());

        $settings->getModel(7);
        $settings->isEnabled(7);

        self::assertSame(
            [
                [ConsentSettings::XML_PATH_MODEL, ScopeInterface::SCOPE_STORE, 7],
                [ConsentSettings::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, 7],
            ],
            $config->reads
        );
    }

    #[DataProvider('models')]
    public function testAModelIsReadByItsValue(mixed $stored, ConsentModel $expected): void
    {
        self::assertSame($expected, $this->settings([ConsentSettings::XML_PATH_MODEL => $stored])->getModel(1));
    }

    /**
     * @return array<string, array{0: mixed, 1: ConsentModel}>
     */
    public static function models(): array
    {
        return [
            'opt-in' => ['opt_in', ConsentModel::OptIn],
            'opt-out' => ['opt_out', ConsentModel::OptOut],
            'notice' => ['notice', ConsentModel::Notice],
            'surrounded by spaces' => [' opt_out ', ConsentModel::OptOut],
            'unknown' => ['opt_maybe', ConsentModel::OptIn],
            'another case' => ['OPT_OUT', ConsentModel::OptIn],
            'empty' => ['', ConsentModel::OptIn],
            'not text' => [['opt_out'], ConsentModel::OptIn],
        ];
    }

    /**
     * @param mixed $stored
     * @param list<string> $expected
     */
    #[DataProvider('grantedLists')]
    public function testTheCategoriesGrantedBeforeADecisionAreReadAsConfigured(mixed $stored, array $expected): void
    {
        self::assertSame(
            $expected,
            $this->settings([ConsentSettings::XML_PATH_GRANTED_BEFORE_DECISION => $stored])->getGrantedBeforeDecision(1)
        );
    }

    /**
     * @return array<string, array{0: mixed, 1: list<string>}>
     */
    public static function grantedLists(): array
    {
        return [
            'nothing configured' => [null, []],
            'empty' => ['', []],
            'two codes, in the order configured' => ['marketing,statistics', ['marketing', 'statistics']],
            'spaces and empty entries' => [' statistics ,, marketing', ['statistics', 'marketing']],
            'a code repeated' => ['statistics,statistics', ['statistics']],
            'not text' => [['statistics'], []],
        ];
    }

    #[DataProvider('lifetimes')]
    public function testALifetimeIsDaysInSecondsAndOneOutOfRangeReadsAs365Days(mixed $stored, int $days): void
    {
        self::assertSame(
            $days * self::DAY,
            $this->settings([ConsentSettings::XML_PATH_LIFETIME_DAYS => $stored])->getLifetime(1)
        );
    }

    /**
     * @return array<string, array{0: mixed, 1: int}>
     */
    public static function lifetimes(): array
    {
        return [
            'one day' => ['1', 1],
            'thirty days' => ['30', 30],
            '400 days' => ['400', 400],
            'surrounded by spaces' => [' 90 ', 90],
            'an integer' => [180, 180],
            'zero' => ['0', 365],
            '401 days' => ['401', 365],
            'not a number' => ['abc', 365],
            'a fraction' => ['12.5', 365],
            'negative' => ['-5', 365],
            'empty' => ['', 365],
            'a huge number' => ['99999999999999999999', 365],
            'a float' => [30.0, 365],
            'nothing' => [null, 365],
        ];
    }

    /**
     * @param array<string, mixed> $values
     */
    private function settings(array $values): ConsentSettings
    {
        return new ConsentSettings(new ScopeConfigFake($values), new LifetimeRange());
    }
}
