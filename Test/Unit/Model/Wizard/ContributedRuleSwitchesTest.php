<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard;

use Hryvinskyi\CookieConsent\Api\Wizard\ContributedRuleSwitchInterface;
use Hryvinskyi\CookieConsent\Model\Wizard\ContributedRuleSwitch;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\CurrentLocaleTranslatorFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The row pool keeps the rows modules declared in pool order and leaves out, logged, every row that is not usable: one
 * keyed by another code, whose source the rule source pool lacks, of another kind, without a title or distinct on
 * and off values, with addresses that are no texts, or naming a setting the wizard lacks — the switch, the category,
 * a fallback or an enabled key. A row's texts are the module's phrases, worded for the admin user.
 */
class ContributedRuleSwitchesTest extends TestCase
{
    use TrackersBlockingScenario;

    public function testUsableRowsAreKeptInPoolOrder(): void
    {
        $rows = $this->switches()->rows();

        self::assertSame(
            ['sample', 'sample_paused', 'sample_managed'],
            array_map(static fn (ContributedRuleSwitchInterface $row): string => $row->getSource(), $rows)
        );
        self::assertSame([], $this->rowLogger()->records);
    }

    /**
     * @param array{
     *     source?: string,
     *     title?: string,
     *     kind?: string,
     *     addresses?: array<mixed>,
     *     switchSetting?: string,
     *     offValue?: string,
     *     categorySetting?: string,
     *     switchFallbackSetting?: string,
     *     categoryFallbackSetting?: string,
     *     enabledSettings?: array<mixed>
     * } $override arguments of the `sample` row replaced
     * @param string $why what the log line says
     */
    #[DataProvider('unusableRows')]
    public function testAnUnusableRowIsLoggedAndLeftOut(array $override, string $why): void
    {
        $rows = $this->switches(['sample' => $this->sampleRow($override)] + $this->declaredRows())->rows();

        self::assertSame(
            ['sample_paused', 'sample_managed'],
            array_map(static fn (ContributedRuleSwitchInterface $row): string => $row->getSource(), $rows)
        );
        self::assertCount(1, $this->rowLogger()->records);
        self::assertStringContainsString($why, $this->rowLogger()->records[0]['message']);
        self::assertSame('sample', $this->rowLogger()->records[0]['context']['row'] ?? null);
    }

    /**
     * @return array<string, array{0: array{
     *     source?: string,
     *     title?: string,
     *     kind?: string,
     *     addresses?: array<mixed>,
     *     switchSetting?: string,
     *     offValue?: string,
     *     categorySetting?: string,
     *     switchFallbackSetting?: string,
     *     categoryFallbackSetting?: string,
     *     enabledSettings?: array<mixed>
     * }, 1: string}>
     */
    public static function unusableRows(): array
    {
        return [
            'keyed by another code' => [['source' => 'sample_other'], 'not keyed by its source code'],
            'an unknown switch setting' => [['switchSetting' => 'sample_gone'], '"sample_gone" is no setting'],
            'an unknown category setting' => [['categorySetting' => 'sample_gone'], '"sample_gone" is no setting'],
            'an unknown switch fallback' => [['switchFallbackSetting' => 'sample_gone'], '"sample_gone" is no setting'],
            'an unknown category fallback' => [
                ['categoryFallbackSetting' => 'sample_gone'],
                '"sample_gone" is no setting',
            ],
            'an unknown enabled key' => [
                ['enabledSettings' => ['sample_enabled', 'sample_gone']],
                '"sample_gone" is no setting',
            ],
            'another kind' => [['kind' => 'pixel'], 'neither a script nor an embed'],
            'no title' => [['title' => ''], 'has no title'],
            'the same on and off values' => [['offValue' => 'held'], 'on and off values'],
            'addresses that are no texts' => [['addresses' => [5]], 'could not be read'],
        ];
    }

    public function testARowWhoseSourceThePoolLacksIsLeftOut(): void
    {
        $orphan = $this->sampleRow(['source' => 'sample_orphan']);

        $rows = $this->switches(['sample_orphan' => $orphan])->rows();

        self::assertSame([], $rows);
        self::assertStringContainsString(
            'no blocking rule source has its code',
            $this->rowLogger()->records[0]['message'] ?? ''
        );
    }

    public function testAnItemThatIsNoRowIsLeftOut(): void
    {
        $rows = $this->switches(['sample' => new \stdClass()])->rows();

        self::assertSame([], $rows);
        self::assertStringContainsString(
            'not a contributed rule switch',
            $this->rowLogger()->records[0]['message'] ?? ''
        );
    }

    public function testARowsTextsAreWordedForTheAdminUserAndItsListsReadInOrder(): void
    {
        $row = new ContributedRuleSwitch(
            new CurrentLocaleTranslatorFake([
                'Sample tags' => 'Beispiel-Tags',
                'Loads on every page and is told the choice.' => 'Lädt auf jeder Seite.',
            ]),
            'sample',
            'Sample tags',
            'Sample Ads',
            'script',
            ['b' => 'tags.example.net/b.js', 'a' => 'tags.example.net/a.js'],
            'sample_mode',
            'held',
            'told',
            'sample_category',
            '',
            '',
            ['master' => 'sample_enabled'],
            'Loads on every page and is told the choice.'
        );

        self::assertSame(
            ['Beispiel-Tags', 'Sample Ads', 'Lädt auf jeder Seite.'],
            [$row->getTitle(), $row->getProvider(), $row->getOffNote()]
        );
        self::assertSame(['tags.example.net/b.js', 'tags.example.net/a.js'], $row->getAddresses());
        self::assertSame(['sample_enabled'], $row->getEnabledSettings());
    }

    public function testListsThatHoldSomethingOtherThanTextFail(): void
    {
        $this->expectException(\UnexpectedValueException::class);

        $this->sampleRow(['enabledSettings' => [['sample_enabled']]])->getEnabledSettings();
    }

    /**
     * The scenario's `sample` row with some of its arguments replaced
     *
     * @param array{
     *     source?: string,
     *     title?: string,
     *     kind?: string,
     *     addresses?: array<mixed>,
     *     switchSetting?: string,
     *     offValue?: string,
     *     categorySetting?: string,
     *     switchFallbackSetting?: string,
     *     categoryFallbackSetting?: string,
     *     enabledSettings?: array<mixed>
     * } $override
     * @return ContributedRuleSwitch
     */
    private function sampleRow(array $override): ContributedRuleSwitch
    {
        return new ContributedRuleSwitch(
            new CurrentLocaleTranslatorFake(),
            $override['source'] ?? 'sample',
            $override['title'] ?? 'Sample tags',
            'Sample Ads',
            $override['kind'] ?? 'script',
            $override['addresses'] ?? ['tags.example.net/tag.js'],
            $override['switchSetting'] ?? 'sample_mode',
            'held',
            $override['offValue'] ?? 'told',
            $override['categorySetting'] ?? 'sample_category',
            $override['switchFallbackSetting'] ?? 'sample_shared_mode',
            $override['categoryFallbackSetting'] ?? 'sample_shared_category',
            $override['enabledSettings'] ?? ['sample_enabled', 'sample_tag_used']
        );
    }
}
