<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Rules;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;

/**
 * Names what a stored blocking rule is, in the Blocking rules page's terms
 */
class RuleKinds
{
    /**
     * The kind of a target
     *
     * @param RuleTarget $target
     * @return RuleKind
     */
    public function ofTarget(RuleTarget $target): RuleKind
    {
        return match ($target) {
            RuleTarget::ScriptSrc => RuleKind::Script,
            RuleTarget::EmbedSrc => RuleKind::Embed,
            RuleTarget::ScriptInline => RuleKind::Inline,
        };
    }

    /**
     * The kind of a stored rule
     *
     * @param BlockingRuleInterface $rule
     * @return RuleKind
     */
    public function of(BlockingRuleInterface $rule): RuleKind
    {
        return $this->ofTarget($rule->getTarget());
    }
}
