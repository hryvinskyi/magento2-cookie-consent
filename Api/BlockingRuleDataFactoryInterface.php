<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\RulePatternInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;

/**
 * Creates the blocking rules a rule set is built from
 *
 * @api
 */
interface BlockingRuleDataFactoryInterface
{
    /**
     * A blocking rule
     *
     * @param RulePatternInterface $pattern
     * @param string $categoryCode in the category-code grammar
     * @param string $label what the storefront calls the held-back thing; may be empty
     * @return BlockingRuleDataInterface
     * @throws InvalidPatternException
     */
    public function create(
        RulePatternInterface $pattern,
        string $categoryCode,
        string $label = ''
    ): BlockingRuleDataInterface;
}
