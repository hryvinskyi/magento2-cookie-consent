<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;

/**
 * The blocking rules of a store: what its storefront holds back, and behind which category
 *
 * The active rules of every source of the pool (see BlockingRuleSourceInterface), in pool order and then each
 * source's own order, labels in the store's wording. A rule whose category the store's policy does not hold — a
 * code no category has, or an inactive category — is left out: no visitor could allow what it holds back.
 *
 * Cached under the store's policy tag (see PolicyCacheTagInterface) and kept for the rest of the request, so a warm
 * cache costs no database query.
 *
 * @api
 */
interface StoreRuleSetInterface
{
    /**
     * The rule set of a storefront store
     *
     * @param int $storeId
     * @return RuleSetInterface
     * @throws PolicyUnavailableException the store's policy, or the store's wording of the labels, cannot be read:
     *     whoever gates steps aside and logs
     */
    public function forStore(int $storeId): RuleSetInterface;

    /**
     * The same rules as data, in the order the rule set was built from, for whoever hands them to the browser
     *
     * @param int $storeId
     * @return list<BlockingRuleDataInterface>
     * @throws PolicyUnavailableException the store's policy, or the store's wording of the labels, cannot be read
     */
    public function rulesForStore(int $storeId): array;
}
