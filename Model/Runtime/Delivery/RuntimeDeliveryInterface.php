<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Delivery;

/**
 * What one delivery mode makes of a store's runtime element: its own attributes and its content, and whether the
 * mode has anything to print for the store at all
 */
interface RuntimeDeliveryInterface
{
    /**
     * The runtime element of a store for this mode
     *
     * Null when the mode has nothing to print for the store, which has been logged.
     *
     * @param int $storeId
     * @return array{attributes: array<string, string>, content: string|null}|null
     * @throws \Magento\Framework\Exception\LocalizedException the address of a file cannot be resolved
     */
    public function element(int $storeId): ?array;
}
