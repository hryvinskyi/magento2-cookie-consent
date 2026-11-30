<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Model\Gate\SkipPathMatcher;
use Hryvinskyi\CookieConsent\Model\Gate\StoreSkipPaths;
use Hryvinskyi\CookieConsent\Model\Runtime\ScriptGuardPart;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleDataFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleEntryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Gate\Fake\HoldBackSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Gate\Fake\StoreBasePathFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake\GateSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake\StoreRuleSetFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use PHPUnit\Framework\TestCase;

/**
 * The script guard is on the page when the store holds scripts back, its own setting is on and the store has a rule
 * for a script or frame address; its slice is those rules as the part reads them, in the rule set's order, and the
 * store's never-block pages as absolute paths
 */
class ScriptGuardPartTest extends TestCase
{
    public function testItIsTheScriptGuardFileOfThisModule(): void
    {
        $part = $this->part(new StoreRuleSetFake());

        self::assertSame('guard-script', $part->getCode());
        self::assertSame('Hryvinskyi_CookieConsent::js/runtime/guard-script.js', $part->getFileId());
    }

    public function testTheSliceBuiltFromTheFixturesRulesAndLinesIsTheFixturesSlice(): void
    {
        $rules = new StoreRuleSetFake($this->fixtureRules());
        $holdBack = new HoldBackSettingsFake(true, Vectors::strings($this->fixture(), 'lines'));
        $base = new StoreBasePathFake(Vectors::string($this->fixture(), 'base'));

        $part = $this->part($rules, new GateSettingsFake(), $holdBack, $base);

        self::assertSame($this->fixture()['slice'] ?? null, $part->config(3));
        self::assertSame([['rulesForStore', 3]], $rules->asked);
        self::assertSame([['skipPaths', 3]], $holdBack->reads);
        self::assertSame([3], $base->asked);
    }

    public function testAStoredRuleCarriesItsIdAsANumberAndAContributedRuleNone(): void
    {
        $rules = $this->part(new StoreRuleSetFake($this->fixtureRules()))->config(1)['rules'];

        self::assertSame(7, $rules[0]['id'] ?? null);
        self::assertArrayNotHasKey('id', $rules[1], 'A contributed rule has no id.');
        self::assertSame(12, $rules[3]['id'] ?? null);
        self::assertStringContainsString('"id":7', (string) json_encode($rules[0]), 'The id is a JSON number.');
    }

    public function testAStoreThatListsNoNeverBlockPageSendsAnEmptyList(): void
    {
        $part = $this->part(new StoreRuleSetFake($this->fixtureRules()));

        self::assertSame([], $part->config(1)['skip']);
    }

    public function testItIsActiveWithBothSettingsOnAndAnAddressRule(): void
    {
        self::assertTrue($this->part(new StoreRuleSetFake($this->fixtureRules()))->isActive(1));
    }

    public function testWithTheScriptGuardSettingOffItIsInactiveAndReadsNoRule(): void
    {
        $rules = new StoreRuleSetFake($this->fixtureRules());

        self::assertFalse($this->part($rules, new GateSettingsFake(false))->isActive(1));
        self::assertSame([], $rules->asked);
    }

    public function testWithHoldingBackOffItIsInactiveAndReadsNoRule(): void
    {
        $rules = new StoreRuleSetFake($this->fixtureRules());
        $holdBack = new HoldBackSettingsFake(false, ['/checkout']);

        self::assertFalse($this->part($rules, new GateSettingsFake(), $holdBack)->isActive(6));
        self::assertSame([], $rules->asked);
        self::assertSame([['holdsBack', 6]], $holdBack->reads);
    }

    public function testAStoreWithInlineTextRulesOnlyOrNoRuleLeavesItOff(): void
    {
        $inline = new StoreRuleSetFake([$this->rule(RuleTarget::ScriptInline, 'statsQueue.push(', 'statistics')]);

        self::assertFalse($this->part($inline)->isActive(1));
        self::assertSame(['rules' => [], 'skip' => []], $this->part($inline)->config(1));
        self::assertFalse($this->part(new StoreRuleSetFake())->isActive(1));
    }

    public function testAFrameRuleAloneTurnsItOn(): void
    {
        $frames = new StoreRuleSetFake([$this->rule(RuleTarget::EmbedSrc, 'maps.example', 'preferences')]);

        self::assertTrue($this->part($frames)->isActive(1));
    }

    public function testRulesThatCannotBeReadAreThrownSoThePartIsLeftOut(): void
    {
        $part = $this->part(new StoreRuleSetFake([], true));

        $this->expectException(PolicyUnavailableException::class);

        $part->isActive(2);
    }

    public function testAStoreThatCannotBeResolvedIsThrownSoThePartIsLeftOut(): void
    {
        $part = $this->part(
            new StoreRuleSetFake($this->fixtureRules()),
            new GateSettingsFake(),
            new HoldBackSettingsFake(true, ['/checkout']),
            new StoreBasePathFake('/', true)
        );

        $this->expectException(\LogicException::class);

        $part->config(2);
    }

    private function part(
        StoreRuleSetFake $rules,
        GateSettingsFake $settings = new GateSettingsFake(),
        HoldBackSettingsFake $holdBack = new HoldBackSettingsFake(),
        StoreBasePathFake $base = new StoreBasePathFake()
    ): ScriptGuardPart {
        return new ScriptGuardPart(
            $rules,
            $settings,
            $holdBack,
            new StoreSkipPaths($holdBack, $base, new SkipPathMatcher())
        );
    }

    /**
     * The guard-script entry of the shared slice fixture
     *
     * @return array<mixed>
     */
    private function fixture(): array
    {
        return Vectors::map(Vectors::load('slices')['guard-script'] ?? null, 'guard-script');
    }

    /**
     * @return list<BlockingRuleDataInterface>
     */
    private function fixtureRules(): array
    {
        return Vectors::ruleEntries($this->fixture(), new RulePatternFactoryFake(), new RuleEntryFactoryFake());
    }

    private function rule(RuleTarget $target, string $pattern, string $category): BlockingRuleDataInterface
    {
        return (new BlockingRuleDataFactoryFake())->create(
            (new RulePatternFactoryFake())->create($target, $pattern),
            $category
        );
    }
}
