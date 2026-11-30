<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

/**
 * How many stored blocking rules each category has
 */
interface RuleCountsInterface
{
    /**
     * The number of stored rules, active or not, per category code, in one grouped query
     *
     * Rules other modules contribute are not stored and are not counted. A category no rule names is not listed.
     *
     * @return array<string, int> keyed by category code
     */
    public function countByCategory(): array;
}
