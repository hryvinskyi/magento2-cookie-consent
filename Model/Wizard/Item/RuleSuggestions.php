<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\KnownTrackersInterface;
use Hryvinskyi\CookieConsent\Api\TrackerEditorListInterface;
use Hryvinskyi\CookieConsent\Api\Wizard\ContributedRuleSwitchInterface;
use Hryvinskyi\CookieConsent\Model\Wizard\ContributedRuleSwitches;

/**
 * The blocking rules the setup wizard suggests: one per provider of the trackers the shop declares or can add, where
 * no rule covers that provider yet
 *
 * A provider is suggested when one of its trackers — declared ones first, then the catalogue's undeclared entries —
 * waits for a category other than the essential one, and none of these covers it:
 * - a stored rule named after the provider or naming it as who serves what it holds back;
 * - a contributed rule row whose title or provider is the provider's name;
 * - the shop itself: a provider that sets a tracker the platform cannot work without serves the shop's own scripts,
 *   and holding those back would break the shop.
 * Names are compared trimmed and without regard to letter case. The suggestion takes the provider's name as its
 * title and the category of its first tracker met. It carries no address: a catalogue entry names a stored item, not
 * the host of the script that writes it, so the person fills the address in. Its reason is a code the step words.
 *
 * @phpstan-type TrackerFact array{provider: string, category: string, required: bool}
 * @phpstan-type SuggestedRule array{
 *     key: string,
 *     title: string,
 *     kind: string,
 *     category: string,
 *     provider: string,
 *     reason: string
 * }
 */
class RuleSuggestions
{
    /**
     * The reason of a suggestion made for the provider of a declared or known tracker
     */
    public const REASON_KNOWN_TRACKER = 'known_tracker';

    private const KEY_PREFIX = 'provider:';
    private const DEFAULT_TEXTS = 0;

    /**
     * @param TrackerEditorListInterface $trackerList
     * @param KnownTrackersInterface $knownTrackers
     * @param CategoryRepositoryInterface $categoryRepository
     * @param ContributedRuleSwitches $switches
     */
    public function __construct(
        private readonly TrackerEditorListInterface $trackerList,
        private readonly KnownTrackersInterface $knownTrackers,
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly ContributedRuleSwitches $switches
    ) {
    }

    /**
     * The suggestions, in the order their providers are first met
     *
     * @param list<BlockingRuleInterface> $storedRules
     * @return list<SuggestedRule>
     */
    public function suggest(array $storedRules): array
    {
        $trackers = $this->trackers();
        $covered = $this->covered($storedRules) + $this->shopProviders($trackers);
        $essential = $this->essentialCategories();

        $suggested = [];
        foreach ($trackers as $tracker) {
            $name = $this->name($tracker['provider']);
            if ($name === '' || isset($covered[$name]) || isset($suggested[$name])
                || isset($essential[$tracker['category']])
            ) {
                continue;
            }
            $suggested[$name] = [
                'key' => self::KEY_PREFIX . $name,
                'title' => trim($tracker['provider']),
                'kind' => ContributedRuleSwitchInterface::KIND_SCRIPT,
                'category' => $tracker['category'],
                'provider' => trim($tracker['provider']),
                'reason' => self::REASON_KNOWN_TRACKER,
            ];
        }

        return array_values($suggested);
    }

    /**
     * The declared trackers, then the undeclared catalogue entries, by provider, category and whether required
     *
     * @return list<TrackerFact>
     */
    private function trackers(): array
    {
        $trackers = [];
        foreach ($this->trackerList->forStore(self::DEFAULT_TEXTS) as $row) {
            $trackers[] = [
                'provider' => $row->getProvider(),
                'category' => $row->getCategoryCode(),
                'required' => $row->isRequired(),
            ];
        }
        foreach ($this->knownTrackers->undeclared() as $entry) {
            $trackers[] = [
                'provider' => $entry->getProvider(),
                'category' => $entry->getCategoryCode(),
                'required' => $entry->isRequired(),
            ];
        }

        return $trackers;
    }

    /**
     * The names stored rules and contributed rows cover
     *
     * @param list<BlockingRuleInterface> $storedRules
     * @return array<string, true>
     */
    private function covered(array $storedRules): array
    {
        $names = [];
        foreach ($storedRules as $rule) {
            $names[] = $rule->getLabel();
            $names[] = $rule->getProvider();
        }
        foreach ($this->switches->rows() as $row) {
            $names[] = $row->getTitle();
            $names[] = $row->getProvider();
        }

        return $this->nameSet($names);
    }

    /**
     * The names of the providers that set a tracker the platform cannot work without
     *
     * @param list<TrackerFact> $trackers
     * @return array<string, true>
     */
    private function shopProviders(array $trackers): array
    {
        $names = [];
        foreach ($trackers as $tracker) {
            if ($tracker['required']) {
                $names[] = $tracker['provider'];
            }
        }

        return $this->nameSet($names);
    }

    /**
     * The codes of the essential categories
     *
     * @return array<string, true>
     */
    private function essentialCategories(): array
    {
        $codes = [];
        foreach ($this->categoryRepository->getList() as $category) {
            if ($category->isEssential()) {
                $codes[$category->getCode()] = true;
            }
        }

        return $codes;
    }

    /**
     * The names as a set, compared form; empty names left out
     *
     * @param list<string> $names
     * @return array<string, true>
     */
    private function nameSet(array $names): array
    {
        $set = [];
        foreach ($names as $name) {
            $compared = $this->name($name);
            if ($compared !== '') {
                $set[$compared] = true;
            }
        }

        return $set;
    }

    /**
     * A name as it is compared: trimmed and lower-cased
     *
     * @param string $name
     * @return string
     */
    private function name(string $name): string
    {
        return mb_strtolower(trim($name));
    }
}
