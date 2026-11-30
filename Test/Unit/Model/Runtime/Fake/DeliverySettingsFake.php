<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake;

use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\DeliveryMode;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\DeliverySettingsInterface;

/**
 * The same delivery mode for every store
 */
class DeliverySettingsFake implements DeliverySettingsInterface
{
    public function __construct(public DeliveryMode $mode)
    {
    }

    public function forStore(int $storeId): DeliveryMode
    {
        return $this->mode;
    }
}
