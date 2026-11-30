<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Delivery;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the delivery setting; a value no form checked, or none at all, reads as external, the shipped default
 */
class DeliverySettings implements DeliverySettingsInterface
{
    public const XML_PATH_DELIVERY = 'hryvinskyi_cookie_consent/runtime/delivery';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): DeliveryMode
    {
        $value = $this->scopeConfig->getValue(self::XML_PATH_DELIVERY, ScopeInterface::SCOPE_STORE, $storeId);

        return (is_string($value) ? DeliveryMode::tryFrom(trim($value)) : null) ?? DeliveryMode::External;
    }
}
