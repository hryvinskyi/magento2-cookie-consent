<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationDataInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;

/**
 * The cookie declaration of a store: its trackers grouped by category, worded for a visitor of that store
 *
 * The answer is cached per store under the store's policy tag (PolicyCacheTagInterface) and kept in memory for the
 * request, so whatever prints it carries that tag and is cleaned with the policy. It is the same for every visitor
 * of the store: nothing of the visitor, their session or their consent goes into it. A warm cache answers without
 * a database query; a cold one reads every tracker with its texts in a fixed number of queries.
 *
 * @api
 */
interface DeclarationInterface
{
    /**
     * The declaration of a storefront store
     *
     * @param int $storeId
     * @return DeclarationDataInterface
     * @throws PolicyUnavailableException the store has no storefront, its wording cannot be read, or a stored
     *     category cannot be declared; nothing is cached for the store then
     */
    public function forStore(int $storeId): DeclarationDataInterface;
}
