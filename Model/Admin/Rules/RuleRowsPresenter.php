<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Rules;

use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleActivityInterface as RuleActivityData;
use Hryvinskyi\CookieConsent\Api\Data\SeenAddressInterface;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Api\RuleActivityInterface;

/**
 * The merchant's stored blocking rules as the Blocking rules page's list reads them, each with what it held back
 *
 * A row is `{"id", "kind": "script"|"embed"|"inline", "label": the rule's own name, may be empty, "patterns",
 * "category": the category code, "active", "placeholder", "placeholderTitle", "origin": "hand"|"observed"|"setup",
 * "createdAt": unix seconds or null, "heldBack": the sessions it held something back in, "share": of the basis, 0 to
 * 1, "basis": "visits"|"reports", "stale", "replacement": the host that probably replaced a stale rule or null,
 * "seen": [{"address", "paths", "morePaths"}]}`. The rows are ordered by the name each is shown under (its name, else
 * its first address), without regard to letter case, then by id. A rule the activity read does not know is shown as
 * one that held nothing back. Addresses, paths and names are what merchants typed or browsers reported: the island
 * renders them as text.
 *
 * @phpstan-type SeenRow array{address: string, paths: list<string>, morePaths: int}
 * @phpstan-type RuleRow array{id: int, kind: string, label: string, patterns: list<string>, category: string,
 *     active: bool, placeholder: bool, placeholderTitle: string, origin: string, createdAt: int|null,
 *     heldBack: int, share: float, basis: string, stale: bool, replacement: string|null, seen: list<SeenRow>}
 */
class RuleRowsPresenter
{
    /**
     * @param BlockingRuleRepositoryInterface $rules
     * @param RuleActivityInterface $activity
     * @param RuleNaming $naming
     * @param RuleKinds $kinds
     */
    public function __construct(
        private readonly BlockingRuleRepositoryInterface $rules,
        private readonly RuleActivityInterface $activity,
        private readonly RuleNaming $naming,
        private readonly RuleKinds $kinds
    ) {
    }

    /**
     * Every stored rule with its activity over the period
     *
     * @param int $days 1 to the longest period the activity reads
     * @return list<RuleRow>
     * @throws \InvalidArgumentException when the days are outside the range the activity reads
     */
    public function rows(int $days): array
    {
        $activity = $this->activity->forRules($days);
        $sorted = [];
        foreach ($this->rules->getList() as $rule) {
            $id = $rule->getId();
            if ($id !== null) {
                $sorted[] = [mb_strtolower($this->naming->nameOf($rule), 'UTF-8'), $id, $rule];
            }
        }
        usort($sorted, static fn (array $left, array $right): int => [$left[0], $left[1]] <=> [$right[0], $right[1]]);

        return array_map(
            fn (array $entry): array => $this->row($entry[2], $entry[1], $activity[$entry[1]] ?? null),
            $sorted
        );
    }

    /**
     * One rule's row
     *
     * @param BlockingRuleInterface $rule
     * @param int $id
     * @param RuleActivityData|null $activity
     * @return RuleRow
     */
    private function row(BlockingRuleInterface $rule, int $id, ?RuleActivityData $activity): array
    {
        return [
            'id' => $id,
            'kind' => $this->kinds->of($rule)->value,
            'label' => $rule->getLabel(),
            'patterns' => $rule->getPatterns(),
            'category' => $rule->getCategoryCode(),
            'active' => $rule->isActive(),
            'placeholder' => $rule->hasPlaceholder(),
            'placeholderTitle' => $rule->getPlaceholderTitle(),
            'origin' => $rule->getOrigin()->value,
            'createdAt' => $rule->getCreatedAt(),
            'heldBack' => $activity?->getHeldBack() ?? 0,
            'share' => $activity?->getShare() ?? 0.0,
            'basis' => ($activity?->getShareBasis() ?? ShareBasis::Visits)->value,
            'stale' => $activity?->isStale() ?? false,
            'replacement' => $activity?->getLikelyReplacement(),
            'seen' => array_map(
                static fn (SeenAddressInterface $seen): array => [
                    'address' => $seen->getAddress(),
                    'paths' => $seen->getPaths(),
                    'morePaths' => $seen->getMorePaths(),
                ],
                $activity?->getRecent() ?? []
            ),
        ];
    }
}
