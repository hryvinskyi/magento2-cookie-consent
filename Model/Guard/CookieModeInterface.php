<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Guard;

/**
 * What one guard mode decides for a cookie write on a store where the module manages consent
 *
 * The guard holds one item per mode, keyed by the mode's value; a mode with no item fails loudly, and the guard
 * then lets the write through.
 */
interface CookieModeInterface
{
    /**
     * Whether the cookie of this name may be written on the store
     *
     * @param string $name
     * @param int $storeId
     * @return bool
     * @throws \Throwable whatever the decision depends on cannot be read; the guard steps aside
     */
    public function allows(string $name, int $storeId): bool;
}
