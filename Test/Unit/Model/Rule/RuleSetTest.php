<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\RuleMatchInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\RuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Rule\RuleSet;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleEntryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleMatchFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleSyntaxPoolFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which category gates a script or an embed, and which stored rule won, against the shared rule vectors
 */
class RuleSetTest extends TestCase
{
    /**
     * @param array<mixed> $case
     */
    #[DataProvider('cases')]
    public function testTheVectorCase(array $case): void
    {
        $rules = $this->ruleSet($case);
        $expect = Vectors::mapOrNull($case, 'expect');

        $target = RuleTarget::from(Vectors::string($case, 'target'));
        $found = $this->ask($rules, $target, Vectors::string($case, 'subject'));

        if ($expect === null) {
            self::assertNull($found);
            return;
        }
        self::assertNotNull($found);
        self::assertSame(Vectors::string($expect, 'category'), $found->getCategoryCode());
        self::assertSame(Vectors::string($expect, 'label'), $found->getLabel());
        self::assertSame(Vectors::ruleId($expect), $found->getRuleId(), 'The match names the stored rule that won.');
    }

    public function testTheVectorsHoldCasesWonByAStoredRuleAndByAContributedOneBesideStoredOnes(): void
    {
        $won = [];
        foreach (Vectors::records(Vectors::load('rule'), 'cases') as $case) {
            $expect = Vectors::mapOrNull($case, 'expect');
            $stored = array_filter(
                Vectors::records($case, 'rules'),
                static fn (array $entry): bool => Vectors::ruleId($entry) !== null
            );
            if ($expect !== null && $stored !== []) {
                $won[] = Vectors::ruleId($expect) === null ? 'contributed' : 'stored';
            }
        }

        self::assertContains('stored', $won);
        self::assertContains('contributed', $won);
    }

    public function testTheVectorsCoverEnoughCasesAndEveryTarget(): void
    {
        $targets = [];
        $cases = Vectors::records(Vectors::load('rule'), 'cases');
        foreach ($cases as $case) {
            $targets[] = Vectors::string($case, 'target');
        }

        self::assertGreaterThanOrEqual(40, count($cases));
        foreach (RuleTarget::cases() as $target) {
            self::assertContains($target->value, $targets);
        }
    }

    public function testAnInlineScriptIsSearchedInItsFirst200000BytesOnly(): void
    {
        $rules = $this->rules([['script_inline', 'tagq(', 'statistics']]);
        $padding = str_repeat('x', 199995);

        self::assertNotNull($rules->forInlineScript($padding . 'tagq(' . str_repeat('y', 9)), 'Ends at the last byte.');
        self::assertNull($rules->forInlineScript($padding . 'xtagq('), 'Crosses the limit.');
        self::assertNull($rules->forInlineScript(str_repeat('x', 300000) . 'tagq('), 'Lies beyond the limit.');
    }

    public function testAnAddressAtTheLengthLimitAfterTrimmingIsRead(): void
    {
        $rules = $this->rules([['script_src', 'tracker.example', 'marketing']]);
        $address = 'https://tracker.example/';
        $longest = $address . str_repeat('a', 2048 - strlen($address));

        self::assertNotNull($rules->forScript("\t " . $longest . " \n"));
        self::assertNull($rules->forScript($longest . 'a'));
    }

    public function testAnAddressRuleWinsByExactHostThenLongerWildcardHostThenLongerPathThenOrder(): void
    {
        $subject = 'https://a.cdn.example.com/x/y/z.js';
        $candidates = [
            ['script_src', '*.example.com/x/', 'preferences'],
            ['script_src', '*.example.com/x/y/', 'statistics'],
            ['script_src', '*.cdn.example.com', 'marketing'],
            ['script_src', 'a.cdn.example.com', 'necessary'],
        ];

        self::assertSame('necessary', $this->winner($candidates, $subject));
        self::assertSame('necessary', $this->winner(array_reverse($candidates), $subject));
        array_pop($candidates);
        self::assertSame('marketing', $this->winner($candidates, $subject));
        self::assertSame('marketing', $this->winner(array_reverse($candidates), $subject));
        array_pop($candidates);
        self::assertSame('statistics', $this->winner($candidates, $subject));
        self::assertSame('statistics', $this->winner(array_reverse($candidates), $subject));
    }

    public function testControlCharactersAndSpacesAreStrippedFromTheEndsOnly(): void
    {
        $rules = $this->rules([['script_src', 'tracker.example', 'marketing']]);

        self::assertNotNull($rules->forScript("\x00\x1F \x0Chttps://tracker.example/x.js\x01\x20\x1F"));
        self::assertNull($rules->forScript("https://tracker\x0B.example/x.js"));
        self::assertNull($rules->forScript("\x7Fhttps://tracker.example/x.js"), 'DEL is not a C0 control.');
    }

    public function testEachTargetAsksOnlyItsOwnRules(): void
    {
        $rules = $this->rules([
            ['script_src', 'scripts.example', 'statistics'],
            ['embed_src', 'frames.example', 'marketing'],
            ['script_inline', 'scripts.example', 'preferences'],
        ]);

        self::assertSame('statistics', $rules->forScript('https://scripts.example/a.js')?->getCategoryCode());
        self::assertNull($rules->forEmbed('https://scripts.example/a.js'));
        self::assertSame('marketing', $rules->forEmbed('https://frames.example/v/1')?->getCategoryCode());
        self::assertNull($rules->forScript('https://frames.example/v/1'));
        $inline = $rules->forInlineScript('load("scripts.example")');
        self::assertSame('preferences', $inline?->getCategoryCode());
    }

    /**
     * @param array<mixed> $case
     * @return RuleSetInterface
     */
    private function ruleSet(array $case): RuleSetInterface
    {
        return new RuleSet(
            new RuleMatchFactoryFake(),
            new RuleSyntaxPoolFake(),
            Vectors::ruleEntries($case, new RulePatternFactoryFake(), new RuleEntryFactoryFake())
        );
    }

    /**
     * @param list<array{0: string, 1: string, 2: string}> $rules target, pattern, category
     * @return RuleSetInterface
     */
    private function rules(array $rules): RuleSetInterface
    {
        $entries = [];
        foreach ($rules as [$target, $pattern, $category]) {
            $entries[] = ['target' => $target, 'pattern' => $pattern, 'category' => $category, 'label' => ''];
        }

        return $this->ruleSet(['rules' => $entries]);
    }

    /**
     * The category of the address rule that wins for the subject
     *
     * @param list<array{0: string, 1: string, 2: string}> $rules target, pattern, category
     * @param string $subject
     * @return string|null
     */
    private function winner(array $rules, string $subject): ?string
    {
        return $this->rules($rules)->forScript($subject)?->getCategoryCode();
    }

    /**
     * The rule set's question for the target, through a map keyed by the target's value
     *
     * @param RuleSetInterface $rules
     * @param RuleTarget $target
     * @param string $subject
     * @return RuleMatchInterface|null
     */
    private function ask(RuleSetInterface $rules, RuleTarget $target, string $subject): ?RuleMatchInterface
    {
        $questions = [
            RuleTarget::ScriptSrc->value => $rules->forScript(...),
            RuleTarget::ScriptInline->value => $rules->forInlineScript(...),
            RuleTarget::EmbedSrc->value => $rules->forEmbed(...),
        ];

        return $questions[$target->value]($subject);
    }

    /**
     * @return array<string, array{0: array<mixed>}>
     */
    public static function cases(): array
    {
        $cases = [];
        foreach (Vectors::records(Vectors::load('rule'), 'cases') as $index => $case) {
            $cases['case #' . $index] = [$case];
        }

        return $cases;
    }
}
