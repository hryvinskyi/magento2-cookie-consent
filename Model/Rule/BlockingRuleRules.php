<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRulePatternException;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\RulePatternFactoryInterface;

/**
 * What a save of a blocking rule may do
 *
 * A rule has from 1 to 10 patterns; each is in its target's grammar and is stored as that grammar normalises it;
 * no pattern is given twice, compared as normalised and without regard to letter case, the way the database's
 * unique key compares them; a rule's target never changes; a pattern belongs to one rule of the target; a rule
 * names a category that exists — any category, the essential one included, because a narrower rule into the
 * essential category is how a merchant exempts one script from a broader rule (an exact host wins over a `*.`
 * host); the name, the placeholder title and the provider are plain text that fits its column.
 *
 * Checks run in that order and the first failure is the reason. What only storage knows — the stored rule, which
 * other rules have one of the patterns, whether the category exists — is handed in by the caller. A delete has no
 * rule.
 */
class BlockingRuleRules
{
    public const MAX_LABEL_LENGTH = 100;
    public const MAX_PATTERNS = 10;

    /**
     * @param RulePatternFactoryInterface $patterns
     */
    public function __construct(private readonly RulePatternFactoryInterface $patterns)
    {
    }

    /**
     * The rule's patterns as its target's grammar normalises them, in the rule's order
     *
     * The first checks of a save: a caller that must look the patterns up first asks for them here.
     *
     * @param BlockingRuleInterface $rule
     * @return list<string>
     * @throws BlockingRuleException no pattern, more than 10, one outside its target's grammar, or one given twice
     */
    public function normalisedPatterns(BlockingRuleInterface $rule): array
    {
        $given = $rule->getPatterns();
        if ($given === []) {
            $this->refuse(BlockingRuleReason::PatternsEmpty);
        }
        if (count($given) > self::MAX_PATTERNS) {
            $this->refuse(BlockingRuleReason::PatternsTooMany);
        }

        $normalised = [];
        foreach ($given as $pattern) {
            try {
                $normalised[] = $this->patterns->create($rule->getTarget(), $pattern)->getValue();
            } catch (InvalidPatternException $e) {
                throw new BlockingRulePatternException(BlockingRuleReason::PatternInvalid, $pattern, 0, $e);
            }
        }

        $seen = [];
        foreach ($normalised as $index => $pattern) {
            $key = mb_strtolower($pattern, 'UTF-8');
            if (isset($seen[$key])) {
                throw new BlockingRulePatternException(BlockingRuleReason::PatternDuplicate, $given[$index]);
            }
            $seen[$key] = true;
        }

        return $normalised;
    }

    /**
     * Refuse a save the rules do not allow
     *
     * @param BlockingRuleInterface $rule what is being saved
     * @param BlockingRuleInterface|null $stored the stored row of the same id, read again; null for a new rule
     * @param array<string,int> $taken each normalised pattern another stored rule of the target has, to its id
     * @param bool $categoryExists whether a category has the rule's category code
     * @return void
     * @throws BlockingRuleException
     */
    public function assertSavable(
        BlockingRuleInterface $rule,
        ?BlockingRuleInterface $stored,
        array $taken,
        bool $categoryExists
    ): void {
        $normalised = $this->normalisedPatterns($rule);
        if ($stored !== null && $rule->getTarget() !== $stored->getTarget()) {
            $this->refuse(BlockingRuleReason::TargetChanged);
        }
        $given = $rule->getPatterns();
        foreach ($normalised as $index => $pattern) {
            if (isset($taken[$pattern])) {
                throw new BlockingRulePatternException(
                    BlockingRuleReason::PatternTaken,
                    $given[$index] ?? $pattern,
                    $taken[$pattern]
                );
            }
        }
        if (!$categoryExists) {
            $this->refuse(BlockingRuleReason::CategoryUnknown);
        }
        if (!$this->textFits($rule->getLabel())) {
            $this->refuse(BlockingRuleReason::LabelInvalid);
        }
        if (!$this->textFits($rule->getPlaceholderTitle())) {
            $this->refuse(BlockingRuleReason::PlaceholderTitleInvalid);
        }
        if (!$this->textFits($rule->getProvider())) {
            $this->refuse(BlockingRuleReason::ProviderInvalid);
        }
    }

    /**
     * Whether a text is UTF-8, at most 100 characters long and free of control characters
     *
     * A control character is any of Unicode's category Cc: C0, DEL and C1. Nothing else is interpreted: the text is
     * plain, escaped wherever it is printed.
     *
     * @param string $text
     * @return bool
     */
    private function textFits(string $text): bool
    {
        return mb_check_encoding($text, 'UTF-8')
            && mb_strlen($text, 'UTF-8') <= self::MAX_LABEL_LENGTH
            && preg_match('/\p{Cc}/u', $text) === 0;
    }

    /**
     * Refuse the change for this reason
     *
     * @param BlockingRuleReason $reason
     * @return never
     * @throws BlockingRuleException
     */
    private function refuse(BlockingRuleReason $reason): never
    {
        throw new BlockingRuleException($reason);
    }
}
