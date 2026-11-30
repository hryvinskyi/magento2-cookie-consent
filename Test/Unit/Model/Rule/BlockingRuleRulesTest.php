<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;
use Hryvinskyi\CookieConsent\Model\Rule\BlockingRuleRules;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every reason a save is refused for, which reason wins when several rules are broken at once, the pattern a refusal
 * names, and the patterns a save stores
 */
class BlockingRuleRulesTest extends TestCase
{
    #[DataProvider('validSaves')]
    public function testAValidSaveIsAllowed(BlockingRuleFake $rule, ?BlockingRuleFake $stored): void
    {
        self::assertNull($this->reason($rule, $stored, false, true));
    }

    /**
     * @return array<string, array{0: BlockingRuleFake, 1: BlockingRuleFake|null}>
     */
    public static function validSaves(): array
    {
        return [
            'a new script address rule' => [self::rule(RuleTarget::ScriptSrc, '*.example.com/js/'), null],
            'a new inline rule' => [self::rule(RuleTarget::ScriptInline, 'pixel('), null],
            'a new embed rule' => [self::rule(RuleTarget::EmbedSrc, 'www.video.example'), null],
            'a stored rule saved with its own target' => [
                self::rule(RuleTarget::ScriptSrc, 'example.com'),
                self::rule(RuleTarget::ScriptSrc, 'example.org'),
            ],
            'a rule into the essential category' => [
                self::rule(RuleTarget::ScriptSrc, 'cdn.example.com', 'necessary'),
                null,
            ],
            'an inactive rule' => [self::rule(RuleTarget::ScriptSrc, 'example.com', active: false), null],
            'an empty label' => [self::rule(RuleTarget::ScriptSrc, 'example.com', label: ''), null],
            'a label of exactly 100 characters' => [
                self::rule(RuleTarget::ScriptSrc, 'example.com', label: str_repeat('l', 100)),
                null,
            ],
            'a label of 100 multibyte characters' => [
                self::rule(RuleTarget::ScriptSrc, 'example.com', label: str_repeat('ü', 100)),
                null,
            ],
            'a label with markup, which is plain text' => [
                self::rule(RuleTarget::ScriptSrc, 'example.com', label: '<b>Video</b> & "maps"'),
                null,
            ],
        ];
    }

    #[DataProvider('refusedSaves')]
    public function testARefusedSaveNamesItsReason(
        BlockingRuleFake $rule,
        ?BlockingRuleFake $stored,
        bool $patternTaken,
        bool $categoryExists,
        BlockingRuleReason $reason
    ): void {
        self::assertSame($reason, $this->reason($rule, $stored, $patternTaken, $categoryExists));
    }

    /**
     * @return array<string, array{0: BlockingRuleFake, 1: BlockingRuleFake|null, 2: bool, 3: bool,
     *     4: BlockingRuleReason}>
     */
    public static function refusedSaves(): array
    {
        $valid = self::rule(RuleTarget::ScriptSrc, 'example.com');

        return [
            'an empty pattern' => [
                self::rule(RuleTarget::ScriptSrc, ''),
                null,
                false,
                true,
                BlockingRuleReason::PatternInvalid,
            ],
            'a host outside the grammar' => [
                self::rule(RuleTarget::EmbedSrc, 'exa mple.com'),
                null,
                false,
                true,
                BlockingRuleReason::PatternInvalid,
            ],
            'an inline fragment that is too short' => [
                self::rule(RuleTarget::ScriptInline, 'ab'),
                null,
                false,
                true,
                BlockingRuleReason::PatternInvalid,
            ],
            'a target that differs from the stored one' => [
                self::rule(RuleTarget::EmbedSrc, 'example.com'),
                self::rule(RuleTarget::ScriptSrc, 'example.com'),
                false,
                true,
                BlockingRuleReason::TargetChanged,
            ],
            'a pattern another rule of the target has' => [$valid, null, true, true, BlockingRuleReason::PatternTaken],
            'a category no category has' => [$valid, null, false, false, BlockingRuleReason::CategoryUnknown],
            'a label of 101 characters' => [
                self::rule(RuleTarget::ScriptSrc, 'example.com', label: str_repeat('l', 101)),
                null,
                false,
                true,
                BlockingRuleReason::LabelInvalid,
            ],
            'a label with a line feed' => [
                self::rule(RuleTarget::ScriptSrc, 'example.com', label: "Video\nplayer"),
                null,
                false,
                true,
                BlockingRuleReason::LabelInvalid,
            ],
            'a label with DEL' => [
                self::rule(RuleTarget::ScriptSrc, 'example.com', label: "Video\x7F"),
                null,
                false,
                true,
                BlockingRuleReason::LabelInvalid,
            ],
            'a label with a C1 control' => [
                self::rule(RuleTarget::ScriptSrc, 'example.com', label: "Video\u{85}"),
                null,
                false,
                true,
                BlockingRuleReason::LabelInvalid,
            ],
            'a label that is not UTF-8' => [
                self::rule(RuleTarget::ScriptSrc, 'example.com', label: "Vid\xC3\x28eo"),
                null,
                false,
                true,
                BlockingRuleReason::LabelInvalid,
            ],
        ];
    }

    #[DataProvider('brokenTwice')]
    public function testTheFirstBrokenRuleIsTheReason(
        BlockingRuleFake $rule,
        ?BlockingRuleFake $stored,
        bool $patternTaken,
        bool $categoryExists,
        BlockingRuleReason $reason
    ): void {
        self::assertSame($reason, $this->reason($rule, $stored, $patternTaken, $categoryExists));
    }

    /**
     * @return array<string, array{0: BlockingRuleFake, 1: BlockingRuleFake|null, 2: bool, 3: bool,
     *     4: BlockingRuleReason}>
     */
    public static function brokenTwice(): array
    {
        $badLabel = str_repeat('l', 101);

        return [
            'the pattern before the target' => [
                self::rule(RuleTarget::EmbedSrc, ''),
                self::rule(RuleTarget::ScriptSrc, 'example.com'),
                true,
                false,
                BlockingRuleReason::PatternInvalid,
            ],
            'the target before the taken pattern' => [
                self::rule(RuleTarget::EmbedSrc, 'example.com', label: $badLabel),
                self::rule(RuleTarget::ScriptSrc, 'example.com'),
                true,
                false,
                BlockingRuleReason::TargetChanged,
            ],
            'the taken pattern before the category' => [
                self::rule(RuleTarget::ScriptSrc, 'example.com', label: $badLabel),
                null,
                true,
                false,
                BlockingRuleReason::PatternTaken,
            ],
            'the category before the label' => [
                self::rule(RuleTarget::ScriptSrc, 'example.com', label: $badLabel),
                null,
                false,
                false,
                BlockingRuleReason::CategoryUnknown,
            ],
        ];
    }

    public function testAnInvalidPatternKeepsTheGrammarsReasonAsTheDetail(): void
    {
        try {
            $this->rules()->assertSavable(self::rule(RuleTarget::ScriptSrc, 'example.com/a#b'), null, [], true);
            self::fail('The pattern was accepted.');
        } catch (BlockingRuleException $exception) {
            self::assertSame(BlockingRuleReason::PatternInvalid, $exception->getReason());
            self::assertSame(InvalidPatternReason::Path, $exception->getPatternReason());
            self::assertSame('example.com/a#b', $exception->getPattern());
            self::assertInstanceOf(InvalidPatternException::class, $exception->getPrevious());
        }
    }

    public function testAnyOtherReasonHasNoPatternDetail(): void
    {
        try {
            $this->rules()->assertSavable(self::rule(RuleTarget::ScriptSrc, 'example.com'), null, [], false);
            self::fail('The unknown category was accepted.');
        } catch (BlockingRuleException $exception) {
            self::assertSame('', $exception->getPattern());
            self::assertNull($exception->getPatternReason());
            self::assertNull($exception->getPrevious());
        }
    }

    public function testTheStoredPatternsAreTheNormalisedOnesInTheRulesOrder(): void
    {
        $rules = $this->rules();

        self::assertSame(
            ['*.example.com/Pixel/', 'cdn.example.org'],
            $rules->normalisedPatterns(
                self::rule(RuleTarget::ScriptSrc, '')->withPatterns(['*.EXAMPLE.Com/Pixel/', 'CDN.example.org'])
            )
        );
        self::assertSame(['pixel('], $rules->normalisedPatterns(self::rule(RuleTarget::ScriptInline, 'pixel(')));
    }

    public function testNormalisingRefusesAPatternOutsideItsGrammar(): void
    {
        $this->expectException(BlockingRuleException::class);

        $this->rules()->normalisedPatterns(self::rule(RuleTarget::ScriptInline, str_repeat('x', 257)));
    }

    public function testTenPatternsAreAllowed(): void
    {
        $patterns = [];
        for ($i = 1; $i <= 10; $i++) {
            $patterns[] = 'cdn' . $i . '.example.com';
        }

        self::assertNull(
            $this->reason(self::rule(RuleTarget::EmbedSrc, '')->withPatterns($patterns), null, false, true)
        );
    }

    /**
     * @param list<string> $patterns
     */
    #[DataProvider('refusedPatternLists')]
    public function testAPatternListIsRefusedForItsReason(
        RuleTarget $target,
        array $patterns,
        BlockingRuleReason $reason,
        string $named
    ): void {
        try {
            $this->rules()->assertSavable(self::rule($target, '')->withPatterns($patterns), null, [], true);
            self::fail('The patterns were accepted.');
        } catch (BlockingRuleException $exception) {
            self::assertSame($reason, $exception->getReason());
            self::assertSame($named, $exception->getPattern());
            self::assertNull($exception->getHolderRuleId());
        }
    }

    /**
     * @return array<string, array{0: RuleTarget, 1: list<string>, 2: BlockingRuleReason, 3: string}>
     */
    public static function refusedPatternLists(): array
    {
        $eleven = [];
        for ($i = 1; $i <= 11; $i++) {
            $eleven[] = 'cdn' . $i . '.example.com';
        }

        return [
            'an empty list' => [RuleTarget::ScriptSrc, [], BlockingRuleReason::PatternsEmpty, ''],
            'eleven patterns' => [RuleTarget::ScriptSrc, $eleven, BlockingRuleReason::PatternsTooMany, ''],
            'the same pattern twice' => [
                RuleTarget::EmbedSrc,
                ['video.example.com/embed', 'video-nocookie.example.com/embed', 'video.example.com/embed'],
                BlockingRuleReason::PatternDuplicate,
                'video.example.com/embed',
            ],
            'one pattern twice once normalised' => [
                RuleTarget::ScriptSrc,
                ['cdn.example.com', 'CDN.Example.com'],
                BlockingRuleReason::PatternDuplicate,
                'CDN.Example.com',
            ],
            'one pattern twice in another letter case of its path' => [
                RuleTarget::ScriptSrc,
                ['cdn.example.com/Pixel', 'cdn.example.com/pixel'],
                BlockingRuleReason::PatternDuplicate,
                'cdn.example.com/pixel',
            ],
            'a second pattern invalid for an address target' => [
                RuleTarget::EmbedSrc,
                ['www.video.example', 'exa mple.com'],
                BlockingRuleReason::PatternInvalid,
                'exa mple.com',
            ],
            'a second inline fragment that is too short' => [
                RuleTarget::ScriptInline,
                ['pixel(', 'ab'],
                BlockingRuleReason::PatternInvalid,
                'ab',
            ],
        ];
    }

    public function testATakenPatternNamesItselfAndTheRuleThatHasIt(): void
    {
        $rule = self::rule(RuleTarget::EmbedSrc, '')
            ->withPatterns(['video.example.com/embed', 'Video-NoCookie.Example.com/embed']);

        try {
            $this->rules()->assertSavable($rule, null, ['video-nocookie.example.com/embed' => 7], true);
            self::fail('The taken pattern was accepted.');
        } catch (BlockingRuleException $exception) {
            self::assertSame(BlockingRuleReason::PatternTaken, $exception->getReason());
            self::assertSame('Video-NoCookie.Example.com/embed', $exception->getPattern());
            self::assertSame(7, $exception->getHolderRuleId());
        }
    }

    public function testAPlaceholderTitleAndAProviderAreTextThatFits(): void
    {
        $title = self::rule(RuleTarget::EmbedSrc, 'video.example.com/embed');
        $title->setPlaceholderTitle(str_repeat('t', 101));
        $provider = self::rule(RuleTarget::EmbedSrc, 'video.example.com/embed');
        $provider->setProvider("You\nTube");
        $fits = self::rule(RuleTarget::EmbedSrc, 'video.example.com/embed');
        $fits->setPlaceholderTitle(str_repeat('ü', 100))->setProvider('Example Video');

        self::assertSame(BlockingRuleReason::PlaceholderTitleInvalid, $this->reason($title, null, false, true));
        self::assertSame(BlockingRuleReason::ProviderInvalid, $this->reason($provider, null, false, true));
        self::assertNull($this->reason($fits, null, false, true));
    }

    private function reason(
        BlockingRuleFake $rule,
        ?BlockingRuleFake $stored,
        bool $patternTaken,
        bool $categoryExists
    ): ?BlockingRuleReason {
        $taken = $patternTaken ? [strtolower($rule->getPattern()) => 1] : [];
        try {
            $this->rules()->assertSavable($rule, $stored, $taken, $categoryExists);
        } catch (BlockingRuleException $exception) {
            return $exception->getReason();
        }

        return null;
    }

    private function rules(): BlockingRuleRules
    {
        return new BlockingRuleRules(new RulePatternFactoryFake());
    }

    private static function rule(
        RuleTarget $target,
        string $pattern,
        string $categoryCode = 'marketing',
        string $label = 'Video',
        bool $active = true
    ): BlockingRuleFake {
        return new BlockingRuleFake($target, $pattern, $categoryCode, $label, $active);
    }
}
