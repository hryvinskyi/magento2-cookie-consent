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
 * A contributor of blocking rules
 *
 * An item of the blocking rule source pool: the `sources` argument of
 * Hryvinskyi\CookieConsent\Model\Rule\RuleCollector, declared in a global di.xml only (an area di.xml that names
 * the argument replaces the whole list instead of adding to it). The rules a merchant stored are the
 * module's own item and come first; a module that knows the addresses of a vendor's scripts adds its item after
 * it. A store's rule set reads the sources in pool order and each source's rules in the order it returns them.
 *
 * A source builds its rules through RulePatternFactoryInterface and BlockingRuleDataFactoryInterface. A label is
 * a source phrase in the module's language: the rule set translates it for each store. What a source returns may
 * depend on the store (a setting of the source's own may decide whether its rules apply at all). A source that
 * throws, or returns anything but a list of blocking rules, is left out of every rule set as a whole and logged
 * with its code; the other sources still count.
 *
 * @api
 */
interface BlockingRuleSourceInterface
{
    /**
     * The source's code, in the category-code grammar, unique in the pool
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * The rules the source contributes for a storefront store
     *
     * @param int $storeId
     * @return list<BlockingRuleDataInterface>
     */
    public function rules(int $storeId): array;
}
