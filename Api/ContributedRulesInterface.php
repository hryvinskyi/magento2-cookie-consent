<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ContributedRuleRowInterface;

/**
 * The blocking rules other modules contribute, as the consent admin shows them
 *
 * Every source of the blocking rule source pool but the merchant's stored rules, in pool order, described for each
 * storefront store view. Rows that are the same in every store view are one row; otherwise each distinct row lists
 * the store views it applies to, rows of a source in the order of their first store view. Two rows are the same
 * when every text, the status, the category, the addresses and the managing module's label and note are. A source
 * that fails to describe itself on any store view is left out as a whole and logged.
 *
 * @api
 */
interface ContributedRulesInterface
{
    /**
     * Every contributed source, described
     *
     * @return list<ContributedRuleRowInterface>
     */
    public function describeAll(): array;
}
