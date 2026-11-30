<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * What a storefront check's result depends on of a store's settings, as one hash
 *
 * A run is stale once the store's fingerprint differs from the one taken when the run started.
 */
interface CheckFingerprintInterface
{
    /**
     * The store's fingerprint now
     *
     * @param int $storeId
     * @return string 64 hexadecimal characters
     */
    public function of(int $storeId): string;
}
