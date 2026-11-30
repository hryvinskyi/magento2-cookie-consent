<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;

/**
 * Creates rule sets
 *
 * @api
 */
interface RuleSetFactoryInterface
{
    /**
     * A rule set over the blocking rules; their order breaks the ties precedence leaves
     *
     * @param list<BlockingRuleDataInterface> $rules
     * @return RuleSetInterface
     */
    public function create(array $rules): RuleSetInterface;
}
