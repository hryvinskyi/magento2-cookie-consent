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
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Rule\BlockingRuleData;
use Hryvinskyi\CookieConsent\Model\Runtime\RuleHitsPart;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake\StoreRuleSetFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Report\Fake\BrowserReportSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\StoreRestAddressFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The rule hit reporter is on the page while the module is on for the store, some sessions report and the store has
 * one of the merchant's stored rules in force; its slice is the observation sample and the store's rule hits address,
 * read from the settings alone
 */
class RuleHitsPartTest extends TestCase
{
    public function testItIsTheRuleHitsFileOfThisModule(): void
    {
        $part = $this->part();

        self::assertSame('rule-hits', $part->getCode());
        self::assertSame('Hryvinskyi_CookieConsent::js/runtime/rule-hits.js', $part->getFileId());
    }

    /**
     * @return array<string, array{bool, float, bool}>
     */
    public static function states(): array
    {
        return [
            'on, a share reports' => [true, 0.1, true],
            'on, every session reports' => [true, 1.0, true],
            'on, no session reports' => [true, 0.0, false],
            'off, a share reports' => [false, 0.1, false],
        ];
    }

    #[DataProvider('states')]
    public function testItIsActiveWhileTheModuleIsOnAndSomeSessionsReport(
        bool $enabled,
        float $sample,
        bool $active
    ): void {
        $part = $this->part(new ConsentSettingsFake($enabled), $sample);

        self::assertSame($active, $part->isActive(1));
    }

    public function testAStoreWithTheModuleOffHasNoReporterWhileTheOthersKeepIt(): void
    {
        $consent = new ConsentSettingsFake();
        $consent->disabledStores = [9];
        $part = $this->part($consent);

        self::assertTrue($part->isActive(1));
        self::assertFalse($part->isActive(9));
    }

    public function testAStoreWhoseRulesAreAllContributedOrThatHasNoRuleHasNoReporter(): void
    {
        $contributed = new StoreRuleSetFake([
            $this->rule(RuleTarget::ScriptSrc, 'cdn.example.net', null),
            $this->rule(RuleTarget::EmbedSrc, 'video.example.net', null),
        ]);

        self::assertFalse($this->part(rules: $contributed)->isActive(1));
        self::assertFalse($this->part(rules: new StoreRuleSetFake())->isActive(1));
    }

    public function testOneStoredRuleOfAnyTargetAmongContributedOnesTurnsItOn(): void
    {
        $rules = new StoreRuleSetFake([
            $this->rule(RuleTarget::ScriptSrc, 'cdn.example.net', null),
            $this->rule(RuleTarget::ScriptInline, 'pxq("init"', 4),
        ]);

        self::assertTrue($this->part(rules: $rules)->isActive(3));
        self::assertSame([['rulesForStore', 3]], $rules->asked);
    }

    public function testTheRulesAreNotReadWhileTheSettingsLeaveItOff(): void
    {
        $rules = new StoreRuleSetFake([$this->rule(RuleTarget::ScriptSrc, 'cdn.example.net', 4)]);

        self::assertFalse($this->part(new ConsentSettingsFake(false), rules: $rules)->isActive(1));
        self::assertFalse($this->part(sample: 0.0, rules: $rules)->isActive(1));
        self::assertSame([], $rules->asked);
    }

    public function testRulesThatCannotBeReadAreThrownSoThePartIsLeftOut(): void
    {
        $part = $this->part(rules: new StoreRuleSetFake([], true));

        $this->expectException(PolicyUnavailableException::class);

        $part->isActive(2);
    }

    public function testTheSliceIsExactlyTheSampleAndTheStoresRuleHitsAddress(): void
    {
        $rules = new StoreRuleSetFake([$this->rule(RuleTarget::ScriptSrc, 'cdn.example.net', 4)]);
        $part = $this->part(sample: 0.4, rules: $rules);

        self::assertSame(
            ['sample' => 0.4, 'endpoint' => 'https://shop.example/rest/store2/V1/cookie-consent/rule-hits'],
            $part->config(2)
        );
        self::assertSame($part->config(2), $part->config(2));
        self::assertSame([], $rules->asked, 'The slice depends on no rule.');
    }

    private function part(
        ConsentSettingsFake $consent = new ConsentSettingsFake(),
        float $sample = 0.1,
        ?StoreRuleSetFake $rules = null
    ): RuleHitsPart {
        return new RuleHitsPart(
            $consent,
            new BrowserReportSettingsFake(sample: $sample),
            $rules ?? new StoreRuleSetFake([$this->rule(RuleTarget::EmbedSrc, 'video.example.net', 12)]),
            new StoreRestAddressFake()
        );
    }

    private function rule(RuleTarget $target, string $pattern, ?int $ruleId): BlockingRuleDataInterface
    {
        return new BlockingRuleData(
            new CategoryCodeGrammar(),
            (new RulePatternFactoryFake())->create($target, $pattern),
            'marketing',
            '',
            $ruleId
        );
    }
}
