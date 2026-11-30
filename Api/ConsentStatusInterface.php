<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ConsentStatusInterface as ConsentStatusDataInterface;

/**
 * Whether the banner is live and setup is done, for one store view or for all of them
 *
 * The status card's facts come from the providers of {@see StatusFactProviderInterface} the configuration lists; a
 * provider that fails is left out and logged, so one broken contributor never hides the status.
 *
 * @api
 */
interface ConsentStatusInterface
{
    /**
     * The status of one store view, or of every store view
     *
     * @param int|null $storeId a storefront store view; null for every one
     * @return ConsentStatusDataInterface
     * @throws \InvalidArgumentException for a store view that has no storefront
     */
    public function forStore(?int $storeId = null): ConsentStatusDataInterface;
}
