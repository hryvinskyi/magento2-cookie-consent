<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Policy;

use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;

/**
 * Builds a store's policy from its sources, every time it is asked, without any cache
 *
 * The sources: the store's consent model and lifetime from its settings, the current revision, and the store's
 * active categories worded for it. The policy carries no hash.
 */
interface PolicyBuilderInterface
{
    /**
     * The policy of a storefront store as its sources say it now
     *
     * @param int $storeId
     * @return PolicyInterface
     * @throws PolicyUnavailableException
     */
    public function build(int $storeId): PolicyInterface;
}
