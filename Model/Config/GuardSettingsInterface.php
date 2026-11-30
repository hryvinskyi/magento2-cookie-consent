<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

use Hryvinskyi\CookieConsent\Api\Data\GuardMode;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;

/**
 * The settings of the cookie guards, read for one store
 *
 * A value can reach the configuration without passing the settings form, so nothing read here is trusted: a mode
 * that is not one of the three reads as off, and a category the store's policy does not hold as an active one reads
 * as the default rule.
 */
interface GuardSettingsInterface
{
    /**
     * How the guards treat a cookie write on the store
     *
     * @param int $storeId
     * @return GuardMode
     */
    public function getMode(int $storeId): GuardMode;

    /**
     * The code of the category a name no declared tracker matches is treated as under the strict mode
     *
     * The stored code when the store's policy holds it as an active category; otherwise — nothing stored, a code no
     * category has, an inactive category — the policy's last category in display order, the most restrictive one
     * by convention.
     *
     * @param int $storeId
     * @param PolicyInterface $policy the store's policy
     * @return string
     */
    public function getUnknownCategory(int $storeId, PolicyInterface $policy): string;
}
