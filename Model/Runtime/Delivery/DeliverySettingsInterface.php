<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Delivery;

/**
 * The delivery setting of a store
 */
interface DeliverySettingsInterface
{
    /**
     * How the store's page receives the runtime; external when the stored value is not one of the modes
     *
     * @param int $storeId
     * @return DeliveryMode
     */
    public function forStore(int $storeId): DeliveryMode;
}
