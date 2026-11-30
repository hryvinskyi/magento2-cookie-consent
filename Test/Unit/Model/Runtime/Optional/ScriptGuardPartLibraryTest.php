<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional;

use Hryvinskyi\CookieConsent\Model\Gate\SkipPathMatcher;
use Hryvinskyi\CookieConsent\Model\Gate\StoreSkipPaths;
use Hryvinskyi\CookieConsent\Model\Runtime\LibraryPart;
use Hryvinskyi\CookieConsent\Model\Runtime\Optional\EmptySlice;
use Hryvinskyi\CookieConsent\Model\Runtime\Optional\LibraryUser;
use Hryvinskyi\CookieConsent\Model\Runtime\ScriptGuardPart;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleDataFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Gate\Fake\HoldBackSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Gate\Fake\StoreBasePathFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake\GateSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake\StoreRuleSetFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use PHPUnit\Framework\TestCase;

/**
 * The script guard and its `rule` library, put together as the container declares them: the library has an empty
 * slice and is on the page exactly when the guard is
 */
class ScriptGuardPartLibraryTest extends TestCase
{
    public function testTheLibrarysSliceIsTheFixturesEmptyOne(): void
    {
        $rule = Vectors::map(Vectors::load('slices')['rule'] ?? null, 'rule');

        self::assertSame($rule['slice'] ?? null, $this->library(new GateSettingsFake())->config(1));
        self::assertSame([], (new EmptySlice())->forStore(9));
    }

    public function testTheLibraryAndTheWrappedGuardAreOnThePageTogether(): void
    {
        $on = new GateSettingsFake();
        $library = $this->library($on);
        $guard = new LibraryUser($this->guard($on), $library);

        self::assertSame('rule', $library->getCode());
        self::assertTrue($library->isActive(1));
        self::assertTrue($guard->isActive(1));
        self::assertSame('guard-script', $guard->getCode());

        $on->scriptGuard = false;

        self::assertFalse($library->isActive(1));
        self::assertFalse($guard->isActive(1));
    }

    public function testWithHoldingBackOffTheLibraryIsOffWithTheGuard(): void
    {
        $holdBack = new HoldBackSettingsFake(false);
        $library = $this->library(new GateSettingsFake(), $holdBack);

        self::assertFalse($library->isActive(1));
        self::assertFalse((new LibraryUser($this->guard(new GateSettingsFake(), $holdBack), $library))->isActive(1));
    }

    public function testWithRulesThatCannotBeReadTheLibraryIsOff(): void
    {
        $library = new LibraryPart(
            'rule',
            'Hryvinskyi_CookieConsent::js/runtime/rule.js',
            new EmptySlice(),
            ['guard-script' => $this->guard(new GateSettingsFake(), new HoldBackSettingsFake(), true)]
        );

        self::assertFalse($library->isActive(1));
    }

    private function library(
        GateSettingsFake $settings,
        HoldBackSettingsFake $holdBack = new HoldBackSettingsFake()
    ): LibraryPart {
        return new LibraryPart(
            'rule',
            'Hryvinskyi_CookieConsent::js/runtime/rule.js',
            new EmptySlice(),
            ['guard-script' => $this->guard($settings, $holdBack)]
        );
    }

    /**
     * The guard over the fixture's rules, or over rules that cannot be read
     *
     * @param GateSettingsFake $settings
     * @param HoldBackSettingsFake $holdBack
     * @param bool $unreadable
     * @return ScriptGuardPart
     */
    private function guard(
        GateSettingsFake $settings,
        HoldBackSettingsFake $holdBack = new HoldBackSettingsFake(),
        bool $unreadable = false
    ): ScriptGuardPart {
        $fixture = Vectors::map(Vectors::load('slices')['guard-script'] ?? null, 'guard-script');

        return new ScriptGuardPart(
            $unreadable
                ? new StoreRuleSetFake([], true)
                : new StoreRuleSetFake(
                    Vectors::rules($fixture, new RulePatternFactoryFake(), new BlockingRuleDataFactoryFake())
                ),
            $settings,
            $holdBack,
            new StoreSkipPaths($holdBack, new StoreBasePathFake(), new SkipPathMatcher())
        );
    }
}
