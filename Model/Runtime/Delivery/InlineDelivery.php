<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Delivery;

use Hryvinskyi\CookieConsent\Api\RuntimeScriptInterface;

/**
 * The store's script printed inside its element: no request stands between the page and the consent
 *
 * The script holds the store's active parts only. It is unavailable when it comes back empty; the store's script
 * has logged why, so nothing is logged here.
 */
class InlineDelivery implements RuntimeDeliveryInterface
{
    /**
     * @param RuntimeScriptInterface $runtime
     */
    public function __construct(private readonly RuntimeScriptInterface $runtime)
    {
    }

    /**
     * @inheritDoc
     */
    public function element(int $storeId): ?array
    {
        $script = $this->runtime->forStore($storeId);

        return $script === '' ? null : ['attributes' => [], 'content' => $script];
    }
}
