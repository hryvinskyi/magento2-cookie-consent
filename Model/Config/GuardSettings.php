<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

use Hryvinskyi\CookieConsent\Api\Data\GuardMode;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the cookie guards' settings of a store view from the configuration, defending against values no form checked
 */
class GuardSettings implements GuardSettingsInterface
{
    public const XML_PATH_MODE = 'hryvinskyi_cookie_consent/guard/mode';
    public const XML_PATH_UNKNOWN_CATEGORY = 'hryvinskyi_cookie_consent/guard/unknown_category';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    /**
     * @inheritDoc
     */
    public function getMode(int $storeId): GuardMode
    {
        $value = $this->scopeConfig->getValue(self::XML_PATH_MODE, ScopeInterface::SCOPE_STORE, $storeId);

        return is_string($value) ? (GuardMode::tryFrom(trim($value)) ?? GuardMode::Off) : GuardMode::Off;
    }

    /**
     * @inheritDoc
     */
    public function getUnknownCategory(int $storeId, PolicyInterface $policy): string
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_UNKNOWN_CATEGORY,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        $code = is_string($value) ? trim($value) : '';
        if ($code !== '' && $policy->hasCode($code)) {
            return $code;
        }

        $codes = $policy->getCodes();
        $last = array_key_last($codes);

        return $last === null ? $policy->getEssentialCode() : $codes[$last];
    }
}
