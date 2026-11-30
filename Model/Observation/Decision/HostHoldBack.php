<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Decision;

use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\RulePatternFactoryInterface;
use Hryvinskyi\CookieConsent\Api\RuleSetFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Rule\RuleEntryFactoryInterface;

/**
 * Finds the merchant's rule that holds a host back, and creates one for it
 *
 * The rules are read whole, in one list read. Whether an active rule holds the host back is the rule set's answer for
 * an address at the root of the host, so a `*.` host or a rule of the same host wins exactly as on the storefront; a
 * rule whose path prefix is longer than `/` holds back only part of the host and is not counted. A rule that no
 * longer makes rule set entries (one changed by hand) is left out of that answer. A host compares with a stored
 * pattern without regard to letter case, as the database compares them.
 */
class HostHoldBack implements HostHoldBackInterface
{
    private const MAX_LABEL = 100;

    /**
     * @param BlockingRuleRepositoryInterface $rules
     * @param BlockingRuleFactoryInterface $ruleFactory
     * @param RulePatternFactoryInterface $patterns
     * @param RuleEntryFactoryInterface $entries
     * @param RuleSetFactoryInterface $ruleSets
     */
    public function __construct(
        private readonly BlockingRuleRepositoryInterface $rules,
        private readonly BlockingRuleFactoryInterface $ruleFactory,
        private readonly RulePatternFactoryInterface $patterns,
        private readonly RuleEntryFactoryInterface $entries,
        private readonly RuleSetFactoryInterface $ruleSets
    ) {
    }

    /**
     * @inheritDoc
     */
    public function holderOf(string $host): ?BlockingRuleInterface
    {
        try {
            $pattern = $this->patterns->create(RuleTarget::ScriptSrc, $host)->getValue();
        } catch (InvalidPatternException) {
            return null;
        }

        $rules = $this->rules->getList();
        foreach ($rules as $rule) {
            if ($rule->getTarget() === RuleTarget::ScriptSrc
                && in_array($pattern, array_map('strtolower', $rule->getPatterns()), true)
            ) {
                return $rule;
            }
        }

        $winner = $this->ruleSets->create($this->entriesOf($rules))->forScript('https://' . $pattern . '/');
        foreach ($rules as $rule) {
            if ($winner !== null && $rule->getId() === $winner->getRuleId()) {
                return $rule;
            }
        }

        return null;
    }

    /**
     * @inheritDoc
     */
    public function holdBack(string $host, string $categoryCode, string $provider): BlockingRuleInterface
    {
        $rule = $this->ruleFactory->create(
            RuleTarget::ScriptSrc,
            $host,
            $categoryCode,
            $provider !== '' ? $provider : substr($host, 0, self::MAX_LABEL),
            true,
            RuleOrigin::Observed
        );
        $rule->setProvider($provider);

        return $this->rules->save($rule);
    }

    /**
     * The rule set entries of the active script rules, one per pattern; a rule that makes none is left out
     *
     * @param list<BlockingRuleInterface> $rules
     * @return list<BlockingRuleDataInterface>
     */
    private function entriesOf(array $rules): array
    {
        $entries = [];
        foreach ($rules as $rule) {
            if (!$rule->isActive() || $rule->getTarget() !== RuleTarget::ScriptSrc) {
                continue;
            }
            try {
                $ruleEntries = [];
                foreach ($rule->getPatterns() as $pattern) {
                    $ruleEntries[] = $this->entries->create(
                        $this->patterns->create(RuleTarget::ScriptSrc, $pattern),
                        $rule->getCategoryCode(),
                        $rule->getLabel(),
                        $rule->getId(),
                        $rule->hasPlaceholder(),
                        $rule->getPlaceholderTitle(),
                        $rule->getProvider()
                    );
                }
                array_push($entries, ...$ruleEntries);
            } catch (InvalidPatternException | \InvalidArgumentException) {
                continue;
            }
        }

        return $entries;
    }
}
