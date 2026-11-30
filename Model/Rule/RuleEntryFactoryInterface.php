<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\RulePatternInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;

/**
 * Creates an entry of a rule set with everything it carries: what the stored rule it comes from is, and how a
 * held-back embed is shown
 *
 * A contributed source creates its rules through BlockingRuleDataFactoryInterface, which leaves these at their
 * defaults; this module creates its stored rules' entries, and every entry it reads back or rewords, through this.
 */
interface RuleEntryFactoryInterface
{
    /**
     * A rule set entry
     *
     * @param RulePatternInterface $pattern
     * @param string $categoryCode in the category-code grammar
     * @param string $label what the storefront calls the held-back thing; may be empty
     * @param int|null $ruleId the merchant's stored rule, positive; null for a contributed rule
     * @param bool $placeholder whether a held-back embed is shown as a placeholder
     * @param string $placeholderTitle what the placeholder calls the embed; empty to use the label
     * @param string $provider who serves what the rule holds back; may be empty
     * @return BlockingRuleDataInterface
     * @throws InvalidPatternException the category code is outside its grammar
     * @throws \InvalidArgumentException the rule id is not positive
     */
    public function create(
        RulePatternInterface $pattern,
        string $categoryCode,
        string $label,
        ?int $ruleId,
        bool $placeholder,
        string $placeholderTitle,
        string $provider
    ): BlockingRuleDataInterface;
}
