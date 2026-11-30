<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;

/**
 * The blocking item's slice of the wizard's state: the rules a merchant stored, and the rules suggested for them
 *
 * `own` holds every stored rule, active or not, in id order, as stored: its name (`title`), kind, addresses, the
 * category it waits for, whether it is on, whether a held-back embed shows a placeholder, who serves it, how it came
 * to be and when it was stored (ISO 8601, UTC). `suggested` is RuleSuggestions' list.
 *
 * @phpstan-import-type SuggestedRule from RuleSuggestions
 * @phpstan-type OwnRule array{
 *     id: int,
 *     title: string,
 *     kind: string,
 *     addresses: list<string>,
 *     category: string,
 *     active: bool,
 *     placeholder: bool,
 *     provider: string,
 *     origin: string,
 *     createdAt: string|null
 * }
 * @phpstan-type Slice array{own: list<OwnRule>, suggested: list<SuggestedRule>}
 */
class BlockingSlice
{
    private const UTC_ISO_8601 = 'Y-m-d\TH:i:s\Z';

    /**
     * @param BlockingRuleRepositoryInterface $ruleRepository
     * @param RuleSuggestions $suggestions
     * @param RuleKinds $kinds
     */
    public function __construct(
        private readonly BlockingRuleRepositoryInterface $ruleRepository,
        private readonly RuleSuggestions $suggestions,
        private readonly RuleKinds $kinds
    ) {
    }

    /**
     * The slice as stored now
     *
     * @return Slice
     */
    public function state(): array
    {
        $rules = $this->ruleRepository->getList();
        $own = [];
        foreach ($rules as $rule) {
            $row = $this->row($rule);
            if ($row !== null) {
                $own[] = $row;
            }
        }

        return ['own' => $own, 'suggested' => $this->suggestions->suggest($rules)];
    }

    /**
     * One stored rule's row; null for a rule without an id, which a stored rule always has
     *
     * @param BlockingRuleInterface $rule
     * @return OwnRule|null
     */
    private function row(BlockingRuleInterface $rule): ?array
    {
        $id = $rule->getId();
        if ($id === null) {
            return null;
        }
        $createdAt = $rule->getCreatedAt();

        return [
            'id' => $id,
            'title' => $rule->getLabel(),
            'kind' => $this->kinds->kindOf($rule->getTarget()),
            'addresses' => $rule->getPatterns(),
            'category' => $rule->getCategoryCode(),
            'active' => $rule->isActive(),
            'placeholder' => $rule->hasPlaceholder(),
            'provider' => $rule->getProvider(),
            'origin' => $rule->getOrigin()->value,
            'createdAt' => $createdAt === null ? null : gmdate(self::UTC_ISO_8601, $createdAt),
        ];
    }
}
