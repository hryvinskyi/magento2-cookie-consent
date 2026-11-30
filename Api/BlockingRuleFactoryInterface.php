<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;

/**
 * Creates a merchant's blocking rule
 *
 * The only way to make a new stored rule, and the only moment its target and its origin are chosen. The rule
 * starts with the one pattern given; setPatterns() gives it more. An embed rule shows a placeholder until told
 * otherwise. Nothing is checked until the rule is saved through the repository.
 *
 * @api
 */
interface BlockingRuleFactoryInterface
{
    /**
     * A new, unsaved blocking rule
     *
     * @param RuleTarget $target what the rule is matched against; never changes
     * @param string $pattern in the target's grammar
     * @param string $categoryCode the code of the category that holds back what the rule recognises
     * @param string $label the rule's name; may be empty
     * @param bool $active
     * @param RuleOrigin $origin how the rule came to be; never changes
     * @return BlockingRuleInterface
     */
    public function create(
        RuleTarget $target,
        string $pattern,
        string $categoryCode,
        string $label = '',
        bool $active = true,
        RuleOrigin $origin = RuleOrigin::Hand
    ): BlockingRuleInterface;
}
