<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Rules;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;

/**
 * What a rule is called on the Blocking rules page: its name, or its first address when it has none
 */
class RuleNaming
{
    /**
     * The name shown for a rule
     *
     * @param BlockingRuleInterface $rule
     * @return string
     */
    public function nameOf(BlockingRuleInterface $rule): string
    {
        $label = trim($rule->getLabel());

        return $label !== '' ? $label : $rule->getPattern();
    }
}
