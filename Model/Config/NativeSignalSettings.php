<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

use Magento\Cookie\Helper\Cookie;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the native signal's settings of a store view from the configuration, defending against values no form
 * checked
 */
class NativeSignalSettings implements NativeSignalSettingsInterface
{
    public const XML_PATH_CATEGORIES = 'hryvinskyi_cookie_consent/signals/native_categories';

    /** The lifetime the platform ships its restriction cookie with: one year */
    public const DEFAULT_LIFETIME = 31536000;

    /** The largest whole number the storefront script reads exactly */
    public const MAX_LIFETIME = 9007199254740991;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    /**
     * @inheritDoc
     */
    public function isRestrictionModeOn(int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(
            Cookie::XML_PATH_COOKIE_RESTRICTION,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritDoc
     */
    public function getRestrictionLifetime(int $storeId): int
    {
        $value = $this->scopeConfig->getValue(
            Cookie::XML_PATH_COOKIE_RESTRICTION_LIFETIME,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        if (is_string($value) && preg_match('/^[1-9][0-9]{0,15}\z/', trim($value)) === 1) {
            $value = (int) trim($value);
        }

        return is_int($value) && $value >= 1 && $value <= self::MAX_LIFETIME ? $value : self::DEFAULT_LIFETIME;
    }

    /**
     * @inheritDoc
     */
    public function getCategoryCodes(int $storeId): array
    {
        $value = $this->scopeConfig->getValue(self::XML_PATH_CATEGORIES, ScopeInterface::SCOPE_STORE, $storeId);
        $items = match (true) {
            is_string($value) => explode(',', $value),
            is_array($value) => $value,
            default => [],
        };

        $codes = [];
        foreach ($items as $item) {
            $code = is_string($item) ? trim($item) : '';
            if ($code !== '' && !in_array($code, $codes, true)) {
                $codes[] = $code;
            }
        }

        return $codes;
    }
}
