<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleMatchInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\RuleMatchFactoryInterface;
use Hryvinskyi\CookieConsent\Api\RuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Rule\Syntax\RuleSyntaxPoolInterface;

/**
 * Rules grouped in a map keyed by their target, each group sorted once by its target's precedence
 *
 * The sort is stable, so rules that precedence does not tell apart keep the order they were given in, and the
 * first rule of a group that matches is the answer.
 */
class RuleSet implements RuleSetInterface
{
    /**
     * Rule target value → rules in precedence order; every target has an entry, empty when it has no rule
     *
     * @var array<string, list<BlockingRuleDataInterface>>
     */
    private readonly array $rules;

    /**
     * @param RuleMatchFactoryInterface $matches
     * @param RuleSyntaxPoolInterface $syntaxes
     * @param list<BlockingRuleDataInterface> $rules
     */
    public function __construct(
        private readonly RuleMatchFactoryInterface $matches,
        RuleSyntaxPoolInterface $syntaxes,
        array $rules
    ) {
        $grouped = [];
        foreach (RuleTarget::cases() as $target) {
            $grouped[$target->value] = [];
        }
        foreach ($rules as $rule) {
            $grouped[$rule->getPattern()->getTarget()->value][] = $rule;
        }

        foreach (RuleTarget::cases() as $target) {
            $syntax = $syntaxes->get($target);
            usort(
                $grouped[$target->value],
                static fn (BlockingRuleDataInterface $a, BlockingRuleDataInterface $b): int => $syntax->compare(
                    $a->getPattern()->getValue(),
                    $b->getPattern()->getValue()
                )
            );
        }

        $this->rules = $grouped;
    }

    /**
     * @inheritDoc
     */
    public function forScript(string $src): ?RuleMatchInterface
    {
        return $this->first(RuleTarget::ScriptSrc, $src);
    }

    /**
     * @inheritDoc
     */
    public function forInlineScript(string $text): ?RuleMatchInterface
    {
        return $this->first(RuleTarget::ScriptInline, $text);
    }

    /**
     * @inheritDoc
     */
    public function forEmbed(string $src): ?RuleMatchInterface
    {
        return $this->first(RuleTarget::EmbedSrc, $src);
    }

    /**
     * The match of the first rule of the target, in precedence order, that recognises the subject
     *
     * @param RuleTarget $target
     * @param string $subject
     * @return RuleMatchInterface|null
     */
    private function first(RuleTarget $target, string $subject): ?RuleMatchInterface
    {
        foreach ($this->rules[$target->value] as $rule) {
            if ($rule->getPattern()->matches($subject)) {
                return $this->matches->create(
                    $rule->getCategoryCode(),
                    $rule->getLabel(),
                    $rule->getRuleId(),
                    $rule->hasPlaceholder(),
                    $rule->getPlaceholderTitle(),
                    $rule->getProvider()
                );
            }
        }

        return null;
    }
}
