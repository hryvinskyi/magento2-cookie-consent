<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;

/**
 * What a store asks its visitors to agree to: its consent model, the current revision, the lifetime of a decision
 * and its active categories worded for the store
 *
 * Cached under the store's policy tag (see PolicyCacheTagInterface) and kept for the rest of the request, so asking
 * several times a request costs nothing, and a warm cache costs no database query. The policy exists whether or
 * not the module is switched on for the store: whoever prints or enforces it checks that setting.
 *
 * @api
 */
interface StorefrontPolicyInterface
{
    /**
     * The policy of a storefront store
     *
     * @param int $storeId
     * @return PolicyInterface
     * @throws PolicyUnavailableException the policy cannot be built: a guard steps aside and logs, the storefront
     *     prints nothing of the module
     */
    public function forStore(int $storeId): PolicyInterface;
}
