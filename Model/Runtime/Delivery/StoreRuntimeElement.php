<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Delivery;

/**
 * Hands a store's runtime element to the delivery of the store's mode, one delivery per mode keyed by the mode's
 * value; a mode with no delivery declared fails loudly
 */
class StoreRuntimeElement implements RuntimeElementInterface
{
    /**
     * @param DeliverySettingsInterface $deliverySettings
     * @param array<array-key,RuntimeDeliveryInterface> $deliveries one item per delivery mode, keyed by its value
     */
    public function __construct(
        private readonly DeliverySettingsInterface $deliverySettings,
        private readonly array $deliveries = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): ?array
    {
        $mode = $this->deliverySettings->forStore($storeId);
        $delivery = $this->deliveries[$mode->value] ?? null;
        if (!$delivery instanceof RuntimeDeliveryInterface) {
            throw new \LogicException('No runtime delivery is declared for the mode "' . $mode->value . '".');
        }

        return $delivery->element($storeId);
    }
}
