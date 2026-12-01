<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

use Hryvinskyi\CookieConsent\Model\Tracker\TrackerRules;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the declaration's settings of a store from the configuration
 */
class DeclarationSettings implements DeclarationSettingsInterface
{
    public const XML_PATH_STORE_PROVIDER = 'hryvinskyi_cookie_consent/declaration/store_provider';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    /**
     * @inheritDoc
     */
    public function storeProvider(int $storeId): ?string
    {
        $value = $this->scopeConfig->getValue(self::XML_PATH_STORE_PROVIDER, ScopeInterface::SCOPE_STORE, $storeId);
        $name = is_string($value) ? trim($value) : '';
        if ($name === ''
            || preg_match('//u', $name) !== 1
            || mb_strlen($name, 'UTF-8') > TrackerRules::MAX_PROVIDER_LENGTH
            || preg_match('/\p{Cc}/u', $name) === 1
        ) {
            return null;
        }

        return $name;
    }
}
