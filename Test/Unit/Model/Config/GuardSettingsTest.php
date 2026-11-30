<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\GuardMode;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Model\Config\GuardSettings;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The guard's settings are read for the store view and never trusted: an unknown mode is off, and an unknown or
 * inactive category is the policy's last category
 */
class GuardSettingsTest extends TestCase
{
    /**
     * @return array<string, array{mixed, GuardMode}>
     */
    public static function modes(): array
    {
        return [
            'off' => ['off', GuardMode::Off],
            'declared' => ['declared', GuardMode::Declared],
            'strict' => ['strict', GuardMode::Strict],
            'strict with spaces' => [' strict ', GuardMode::Strict],
            'another case' => ['Strict', GuardMode::Off],
            'unknown' => ['paranoid', GuardMode::Off],
            'empty' => ['', GuardMode::Off],
            'nothing stored' => [null, GuardMode::Off],
            'a number' => [1, GuardMode::Off],
            'a list' => [['strict'], GuardMode::Off],
        ];
    }

    #[DataProvider('modes')]
    public function testTheModeIsOneOfTheThreeOrOff(mixed $stored, GuardMode $mode): void
    {
        $config = new ScopeConfigFake([GuardSettings::XML_PATH_MODE => $stored]);

        self::assertSame($mode, (new GuardSettings($config))->getMode(4));
        self::assertSame([[GuardSettings::XML_PATH_MODE, ScopeInterface::SCOPE_STORE, 4]], $config->reads);
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function unknownCategories(): array
    {
        return [
            'an active category' => ['statistics', 'statistics'],
            'the essential category' => ['necessary', 'necessary'],
            'with spaces' => [' preferences ', 'preferences'],
            'nothing chosen' => ['', 'marketing'],
            'nothing stored' => [null, 'marketing'],
            'a category the policy does not hold' => ['retired', 'marketing'],
            'a value that is not text' => [['statistics'], 'marketing'],
        ];
    }

    #[DataProvider('unknownCategories')]
    public function testTheUnknownCategoryIsAnActiveOneOrThePolicysLast(mixed $stored, string $code): void
    {
        $config = new ScopeConfigFake([GuardSettings::XML_PATH_UNKNOWN_CATEGORY => $stored]);

        self::assertSame($code, (new GuardSettings($config))->getUnknownCategory(2, $this->policy()));
        self::assertSame(
            [[GuardSettings::XML_PATH_UNKNOWN_CATEGORY, ScopeInterface::SCOPE_STORE, 2]],
            $config->reads
        );
    }

    public function testAPolicyOfTheEssentialCategoryAloneTreatsUnknownNamesAsEssential(): void
    {
        $categories = new PolicyCategoryFactoryFake();
        $policy = (new PolicyFactoryFake())->create(ConsentModel::OptIn, 1, 86400, [
            $categories->create('necessary', true, 'Necessary', ''),
        ]);

        self::assertSame('necessary', (new GuardSettings(new ScopeConfigFake()))->getUnknownCategory(1, $policy));
    }

    private function policy(): PolicyInterface
    {
        $categories = new PolicyCategoryFactoryFake();

        return (new PolicyFactoryFake())->create(ConsentModel::OptIn, 7, 31536000, [
            $categories->create('necessary', true, 'Necessary', ''),
            $categories->create('preferences', false, 'Preferences', ''),
            $categories->create('statistics', false, 'Statistics', ''),
            $categories->create('marketing', false, 'Marketing', ''),
        ]);
    }
}
