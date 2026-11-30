<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Guard;

/**
 * What a guarded mode does with a cookie no declared tracker matches, once the name has been reported
 */
interface UnknownCookieRuleInterface
{
    /**
     * Whether an undeclared cookie may be written on the store
     *
     * @param int $storeId
     * @return bool
     * @throws \Throwable whatever the rule depends on cannot be read; the guard steps aside
     */
    public function allows(int $storeId): bool;
}
