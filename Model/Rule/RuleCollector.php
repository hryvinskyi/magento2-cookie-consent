<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceInterface;
use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Text\PhraseTranslatorInterface;
use Hryvinskyi\CookieConsent\Model\Text\StoreEnvironmentException;
use Psr\Log\LoggerInterface;

/**
 * Collects a store's blocking rules from the source pool, as the store's rule set is built from them
 *
 * The sources are read in pool order and each source's rules in the order it returns them. One source's fault is
 * not the page's: a source that throws, whose code is outside the category-code grammar or already taken by an
 * earlier source, or that returns anything but a list of blocking rules is left out as a whole and logged as
 * critical with its code; the other sources still count. A rule whose category the store's policy does not hold —
 * a code no category has, or an inactive category — is dropped, because no visitor could allow what it holds back.
 * The labels and placeholder titles that are left are translated for the store in one call, a stored rule's the
 * same way as a contributed one's, so a merchant translates them by the platform's own means; every other field of
 * a rule stays as it was.
 *
 * The pool is also read as it is by what describes the contributed sources to a merchant.
 */
class RuleCollector
{
    /**
     * @param StorefrontPolicyInterface $policies
     * @param PhraseTranslatorInterface $translator
     * @param RuleEntryFactoryInterface $ruleFactory
     * @param CategoryCodeGrammarInterface $grammar
     * @param LoggerInterface $logger
     * @param array<array-key,BlockingRuleSourceInterface> $sources the source pool, from any module, in its order
     */
    public function __construct(
        private readonly StorefrontPolicyInterface $policies,
        private readonly PhraseTranslatorInterface $translator,
        private readonly RuleEntryFactoryInterface $ruleFactory,
        private readonly CategoryCodeGrammarInterface $grammar,
        private readonly LoggerInterface $logger,
        private readonly array $sources = []
    ) {
    }

    /**
     * The rules of a storefront store, labels in the store's wording
     *
     * @param int $storeId
     * @return list<BlockingRuleDataInterface>
     * @throws PolicyUnavailableException the store's policy, or the store's wording, cannot be read
     */
    public function collect(int $storeId): array
    {
        $policy = $this->policies->forStore($storeId);

        $held = [];
        $codes = [];
        foreach ($this->sources as $name => $source) {
            foreach ($this->sourceRules((string) $name, $source, $storeId, $codes) as $rule) {
                if ($this->isHeldBy($rule, $policy)) {
                    $held[] = $rule;
                }
            }
        }

        return $this->translated($storeId, $held);
    }

    /**
     * The sources of the pool, keyed by their name in it, in pool order, as declared: nothing is checked
     *
     * @return array<string, BlockingRuleSourceInterface>
     */
    public function sources(): array
    {
        $sources = [];
        foreach ($this->sources as $name => $source) {
            $sources[(string) $name] = $source;
        }

        return $sources;
    }

    /**
     * The rules of one source; none when the source is at fault, which is logged
     *
     * @param string $name the source's name in the pool, for the log when its own code cannot be read
     * @param BlockingRuleSourceInterface $source
     * @param int $storeId
     * @param array<string,true> $codes the codes of the sources read so far; this source's is added
     * @return list<BlockingRuleDataInterface>
     */
    private function sourceRules(string $name, BlockingRuleSourceInterface $source, int $storeId, array &$codes): array
    {
        $code = $name;
        try {
            $code = $source->getCode();
            if (!$this->grammar->isValid($code) || isset($codes[$code])) {
                $this->skip($code, 'its code is outside the grammar or already taken by another source');

                return [];
            }
            $codes[$code] = true;
            $rules = $this->rulesOnly($source->rules($storeId));
        } catch (\Throwable $e) {
            $this->skip($code, 'it failed', $e);

            return [];
        }
        if ($rules === null) {
            $this->skip($code, 'it returned something that is not a list of blocking rules');

            return [];
        }

        return $rules;
    }

    /**
     * The value as a list of blocking rules; null when it is anything else, or holds anything else
     *
     * @param mixed $rules what a source returned
     * @return list<BlockingRuleDataInterface>|null
     */
    private function rulesOnly(mixed $rules): ?array
    {
        if (!is_array($rules) || !array_is_list($rules)) {
            return null;
        }
        $checked = [];
        foreach ($rules as $rule) {
            if (!$rule instanceof BlockingRuleDataInterface) {
                return null;
            }
            $checked[] = $rule;
        }

        return $checked;
    }

    /**
     * Whether the store's policy holds the category the rule gates into
     *
     * @param BlockingRuleDataInterface $rule
     * @param PolicyInterface $policy
     * @return bool
     */
    private function isHeldBy(BlockingRuleDataInterface $rule, PolicyInterface $policy): bool
    {
        return $policy->hasCode($rule->getCategoryCode());
    }

    /**
     * The rules with their labels and placeholder titles in the store's wording; a rule without either stays as it is
     *
     * @param int $storeId
     * @param list<BlockingRuleDataInterface> $rules
     * @return list<BlockingRuleDataInterface>
     * @throws PolicyUnavailableException the store's wording cannot be read
     */
    private function translated(int $storeId, array $rules): array
    {
        $labels = [];
        foreach ($rules as $rule) {
            foreach ([$rule->getLabel(), $rule->getPlaceholderTitle()] as $phrase) {
                if ($phrase !== '') {
                    $labels[$phrase] = true;
                }
            }
        }
        if ($labels === []) {
            return $rules;
        }

        try {
            $wording = $this->translator->inStore($storeId, array_map('strval', array_keys($labels)));
        } catch (StoreEnvironmentException $e) {
            throw new PolicyUnavailableException(PolicyUnavailableReason::StoreEnvironment, $storeId, $e);
        }

        $worded = [];
        foreach ($rules as $rule) {
            $label = $rule->getLabel();
            $title = $rule->getPlaceholderTitle();
            $worded[] = $label === '' && $title === ''
                ? $rule
                : $this->ruleFactory->create(
                    $rule->getPattern(),
                    $rule->getCategoryCode(),
                    $label === '' ? '' : ($wording[$label] ?? $label),
                    $rule->getRuleId(),
                    $rule->hasPlaceholder(),
                    $title === '' ? '' : ($wording[$title] ?? $title),
                    $rule->getProvider()
                );
        }

        return $worded;
    }

    /**
     * Log a source that is left out
     *
     * @param string $code
     * @param string $why
     * @param \Throwable|null $exception
     * @return void
     */
    private function skip(string $code, string $why, ?\Throwable $exception = null): void
    {
        $context = ['source' => $code];
        if ($exception !== null) {
            $context['exception'] = $exception;
        }
        $this->logger->critical(
            'A blocking rule source is left out of the rule set because ' . $why . ': ' . $code,
            $context
        );
    }
}
