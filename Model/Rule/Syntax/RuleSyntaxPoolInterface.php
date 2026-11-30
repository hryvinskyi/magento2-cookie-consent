<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Syntax;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;

/**
 * The syntax of each rule target
 */
interface RuleSyntaxPoolInterface
{
    /**
     * The syntax of the target's patterns
     *
     * @param RuleTarget $target
     * @return RuleSyntaxInterface
     */
    public function get(RuleTarget $target): RuleSyntaxInterface;
}
