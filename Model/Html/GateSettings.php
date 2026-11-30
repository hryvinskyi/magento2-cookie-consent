<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Html;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the gates' settings of a store, in the store's scope
 */
class GateSettings implements GateSettingsInterface
{
    public const XML_PATH_SCRIPT_GUARD = 'hryvinskyi_cookie_consent/gate/script_guard';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    /**
     * @inheritDoc
     */
    public function guardsCreatedScripts(int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_SCRIPT_GUARD, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
