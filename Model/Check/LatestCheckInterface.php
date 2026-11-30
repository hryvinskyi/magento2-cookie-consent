<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * The newest finished storefront check of a store view
 *
 * For a wizard opened after the check ran, and for whatever reports the store's last check elsewhere in the admin.
 *
 * @phpstan-import-type CheckStatusShape from CheckStatusView
 */
interface LatestCheckInterface
{
    /**
     * The newest finished run, presented as the status endpoint presents it; null when the store has none
     *
     * @param int $storeId
     * @return CheckStatusShape|null
     * @throws CheckRefusedException the store view does not exist
     */
    public function latest(int $storeId): ?array;
}
