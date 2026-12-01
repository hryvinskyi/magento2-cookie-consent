<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Delivery;

/**
 * The head element that delivers a store's runtime, and with it the one answer to whether the store's runtime is
 * available for its page
 */
interface RuntimeElementInterface
{
    /**
     * The head element that delivers the store's runtime under the store's delivery mode
     *
     * Null when the runtime is unavailable for the store, which has been logged.
     *
     * @param int $storeId
     * @return array{attributes: array<string, string>, content: string|null}|null
     * @throws \LogicException no delivery is declared for the store's mode
     * @throws \Magento\Framework\Exception\LocalizedException the address of a file cannot be resolved
     */
    public function forStore(int $storeId): ?array;
}
