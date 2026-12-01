<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\FlaggedHostInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\ObservationFlagsInterface;
use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Api\UncoveredHostsInterface;
use Hryvinskyi\CookieConsent\Model\Declaration\StoreProviderInterface;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;

/**
 * Lists the flagged hosts that no active script rule of any store view covers, with a name and a category for a
 * rule that would
 *
 * The rules are each storefront store view's rule set — every active rule of every source, the merchant's and the
 * contributed ones, whose category the store view's policy holds — read from the cache the storefront warms. The
 * suggestions are read in one query for every listed host's names; a host whose names have none is named after
 * itself, with no category.
 *
 * @phpstan-import-type CatalogueSuggestion from CatalogueSuggestionRowsInterface
 * @phpstan-type SuggestionsByName array<string, CatalogueSuggestion>
 */
class UncoveredHosts implements UncoveredHostsInterface
{
    /** The scope whose name a provider that is the store goes by: the admin page has no other */
    private const DEFAULT_SCOPE = 0;

    /**
     * @param ObservationFlagsInterface $flags
     * @param StorefrontStoresInterface $stores
     * @param StoreRuleSetInterface $ruleSets
     * @param HostCoverage $coverage
     * @param CatalogueSuggestionRowsInterface $suggestions
     * @param UncoveredHostFactoryInterface $hosts
     * @param StoreProviderInterface $storeProvider
     */
    public function __construct(
        private readonly ObservationFlagsInterface $flags,
        private readonly StorefrontStoresInterface $stores,
        private readonly StoreRuleSetInterface $ruleSets,
        private readonly HostCoverage $coverage,
        private readonly CatalogueSuggestionRowsInterface $suggestions,
        private readonly UncoveredHostFactoryInterface $hosts,
        private readonly StoreProviderInterface $storeProvider
    ) {
    }

    /**
     * @inheritDoc
     */
    public function list(int $days = 7): array
    {
        $flagged = $this->flags->flaggedWaiting($days);
        $patterns = $this->scriptPatterns();
        $uncovered = array_values(array_filter(
            $flagged,
            fn (FlaggedHostInterface $host): bool => $host->getHost() !== ''
                && !$this->isCovered($host->getHost(), $patterns)
        ));
        if ($uncovered === []) {
            return [];
        }

        $names = [];
        foreach ($uncovered as $host) {
            array_push($names, ...$host->getNames());
        }
        $suggestions = $this->suggestions->forNames(array_values(array_unique($names)));

        $listed = [];
        foreach ($uncovered as $host) {
            $suggestion = $this->suggestionFor($host->getNames(), $suggestions);
            $listed[] = $this->hosts->create(
                $host->getHost(),
                $host->getNames(),
                $host->getFlag(),
                $host->getShare(),
                $host->getShareBasis(),
                $suggestion === null || $suggestion['provider'] === ''
                    ? $host->getHost()
                    : $this->storeProvider->shown($suggestion['provider'], self::DEFAULT_SCOPE),
                $suggestion === null || $suggestion['category'] === '' ? null : $suggestion['category']
            );
        }

        return $listed;
    }

    /**
     * The distinct patterns of every store view's active script rules
     *
     * A store view whose rules cannot be read adds none.
     *
     * @return list<string>
     */
    private function scriptPatterns(): array
    {
        $patterns = [];
        foreach ($this->stores->ids() as $storeId) {
            try {
                $rules = $this->ruleSets->rulesForStore($storeId);
            } catch (PolicyUnavailableException) {
                continue;
            }
            foreach ($rules as $rule) {
                if ($this->isScriptRule($rule)) {
                    $patterns[$rule->getPattern()->getValue()] = true;
                }
            }
        }

        return array_map('strval', array_keys($patterns));
    }

    /**
     * Whether the rule is matched against a script's address
     *
     * @param BlockingRuleDataInterface $rule
     * @return bool
     */
    private function isScriptRule(BlockingRuleDataInterface $rule): bool
    {
        return $rule->getPattern()->getTarget() === RuleTarget::ScriptSrc;
    }

    /**
     * Whether one of the patterns covers the host
     *
     * @param string $host
     * @param list<string> $patterns
     * @return bool
     */
    private function isCovered(string $host, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if ($this->coverage->covers($pattern, $host)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The suggestion of the first of the names that has one
     *
     * @param list<string> $names
     * @param SuggestionsByName $suggestions
     * @return CatalogueSuggestion|null
     */
    private function suggestionFor(array $names, array $suggestions): ?array
    {
        foreach ($names as $name) {
            if (isset($suggestions[$name])) {
                return $suggestions[$name];
            }
        }

        return null;
    }
}
