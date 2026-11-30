<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Delivery;

/**
 * The runtime printed inside its element: no request stands between the page and the consent
 */
class InlineDelivery implements RuntimeDeliveryInterface
{
    /**
     * @inheritDoc
     */
    public function element(int $storeId, string $script): array
    {
        return ['attributes' => [], 'content' => $script];
    }
}
