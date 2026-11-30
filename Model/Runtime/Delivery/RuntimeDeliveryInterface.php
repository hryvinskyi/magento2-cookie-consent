<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Delivery;

/**
 * What one delivery mode makes of the runtime element: its own attributes and its content
 */
interface RuntimeDeliveryInterface
{
    /**
     * The runtime element of a store for this mode
     *
     * @param int $storeId
     * @param string $script the store's assembled runtime
     * @return array{attributes: array<string, string>, content: string|null}
     * @throws \LogicException the store cannot be resolved
     */
    public function element(int $storeId, string $script): array;
}
