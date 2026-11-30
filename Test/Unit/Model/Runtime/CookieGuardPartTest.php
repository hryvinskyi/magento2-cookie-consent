<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\GuardMode;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnStorageNames;
use Hryvinskyi\CookieConsent\Model\Config\GuardSettings;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNames;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieNameGrammar;
use Hryvinskyi\CookieConsent\Model\Runtime\CookieGuardPart;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontPolicyFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Guard\Fake\GuardSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The browser's cookie guard is on the page of a store whose guard mode is not off, and its slice is the mode and
 * the category an undeclared name is treated as, resolved by the server's own rule
 */
class CookieGuardPartTest extends TestCase
{
    public function testItIsTheCookieGuardFileOfThisModule(): void
    {
        $part = new CookieGuardPart(new GuardSettingsFake(), new StorefrontPolicyFake($this->policy()), $this->own());

        self::assertSame('guard-cookie', $part->getCode());
        self::assertSame('Hryvinskyi_CookieConsent::js/runtime/guard-cookie.js', $part->getFileId());
    }

    /**
     * @return array<string, array{GuardMode, bool}>
     */
    public static function modes(): array
    {
        return [
            'off' => [GuardMode::Off, false],
            'declared' => [GuardMode::Declared, true],
            'strict' => [GuardMode::Strict, true],
        ];
    }

    #[DataProvider('modes')]
    public function testItIsActiveWhenTheModeIsNotOff(GuardMode $mode, bool $active): void
    {
        $policies = new StorefrontPolicyFake($this->policy());
        $part = new CookieGuardPart(new GuardSettingsFake($mode), $policies, $this->own());

        self::assertSame($active, $part->isActive(5));
        self::assertSame([], $policies->asked, 'Whether it is on needs no policy.');
    }

    public function testTheSliceCarriesTheResolvedCategoryUnderEitherGuardingMode(): void
    {
        $policies = new StorefrontPolicyFake($this->policy());
        $own = [['session_storage', 'hryvinskyi-consent-check']];
        $declared = new CookieGuardPart(new GuardSettingsFake(GuardMode::Declared), $policies, $this->own());
        $strict = new CookieGuardPart(new GuardSettingsFake(GuardMode::Strict, 'statistics'), $policies, $this->own());

        self::assertSame(['mode' => 'declared', 'unknown' => 'marketing', 'own' => $own], $declared->config(5));
        self::assertSame(['mode' => 'strict', 'unknown' => 'statistics', 'own' => $own], $strict->config(5));
        self::assertSame([5, 5], $policies->asked);
    }

    public function testAPolicyThatCannotBeBuiltLeavesTheSliceUnbuilt(): void
    {
        $failure = new PolicyUnavailableException(PolicyUnavailableReason::InvalidPolicy, 5);
        $policies = new class ($this->policy(), $failure) extends StorefrontPolicyFake {
            public function __construct(PolicyInterface $policy, private readonly \Throwable $failure)
            {
                parent::__construct($policy);
            }

            public function forStore(int $storeId): PolicyInterface
            {
                throw $this->failure;
            }
        };

        $this->expectExceptionObject($failure);

        (new CookieGuardPart(new GuardSettingsFake(GuardMode::Strict), $policies, $this->own()))->config(5);
    }

    public function testTheSliceBuiltFromTheFixturesSettingsIsTheFixturesSlice(): void
    {
        $entry = Vectors::map(Vectors::load('slices')['guard-cookie'] ?? null, 'guard-cookie');
        $stored = Vectors::map($entry['settings'] ?? null, 'guard-cookie.settings');
        $settings = new GuardSettings(new ScopeConfigFake([
            GuardSettings::XML_PATH_MODE => Vectors::string($stored, 'mode'),
            GuardSettings::XML_PATH_UNKNOWN_CATEGORY => Vectors::string($stored, 'unknownCategory'),
        ]));
        $policy = Vectors::policy(
            Vectors::map($entry['policy'] ?? null, 'guard-cookie.policy'),
            new PolicyFactoryFake(),
            new PolicyCategoryFactoryFake()
        );
        $part = new CookieGuardPart($settings, new StorefrontPolicyFake($policy), $this->own());

        self::assertTrue($part->isActive(1));
        self::assertSame(Vectors::map($entry['slice'] ?? null, 'guard-cookie.slice'), $part->config(1));
    }

    private function own(): OwnStorageNames
    {
        return new OwnStorageNames(new ConsentCookieNames(new ScopeConfigFake(), new CookieNameGrammar()));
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
