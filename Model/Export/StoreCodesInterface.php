<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export;

/**
 * The code an export writes for a store view
 */
interface StoreCodesInterface
{
    /**
     * The store view's code; its id in digits when the store view no longer exists
     *
     * @param int $storeId
     * @return string
     */
    public function code(int $storeId): string;
}
