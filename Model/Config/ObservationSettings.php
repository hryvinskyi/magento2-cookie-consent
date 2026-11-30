<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the inbox's settings, and how much browsers may report to it, defending against values no form checked
 *
 * Whether names are collected is read for a store; every other setting from the default scope.
 */
class ObservationSettings implements ObservationSettingsInterface, BrowserReportSettingsInterface
{
    public const XML_PATH_ENABLED = 'hryvinskyi_cookie_consent/observations/enabled';
    public const XML_PATH_CAP = 'hryvinskyi_cookie_consent/observations/cap';
    public const XML_PATH_KEEP_DAYS = 'hryvinskyi_cookie_consent/observations/keep_days';
    public const XML_PATH_CLIENT_LIMIT = 'hryvinskyi_cookie_consent/observations/client_limit_per_minute';
    public const XML_PATH_STORE_LIMIT = 'hryvinskyi_cookie_consent/observations/store_limit_per_minute';
    public const XML_PATH_SAMPLE = 'hryvinskyi_cookie_consent/observations/sample';

    /** Digits, a point and digits, or a point and digits: a decimal number without sign or exponent */
    private const DECIMAL = '/\A(?:[0-9]{1,9}(?:\.[0-9]{0,9})?|\.[0-9]{1,9})\z/';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param ObservationSettingsRange $range
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly ObservationSettingsRange $range
    ) {
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getCap(): int
    {
        return $this->wholeNumber(ObservationSettingsRange::CAP, self::XML_PATH_CAP);
    }

    /**
     * @inheritDoc
     */
    public function getKeepDays(): int
    {
        return $this->wholeNumber(ObservationSettingsRange::KEEP_DAYS, self::XML_PATH_KEEP_DAYS);
    }

    /**
     * @inheritDoc
     */
    public function getClientLimitPerMinute(): int
    {
        return $this->wholeNumber(ObservationSettingsRange::CLIENT_LIMIT_PER_MINUTE, self::XML_PATH_CLIENT_LIMIT);
    }

    /**
     * @inheritDoc
     */
    public function getStoreLimitPerMinute(): int
    {
        return $this->wholeNumber(ObservationSettingsRange::STORE_LIMIT_PER_MINUTE, self::XML_PATH_STORE_LIMIT);
    }

    /**
     * @inheritDoc
     */
    public function getSample(): float
    {
        return $this->share($this->scopeConfig->getValue(self::XML_PATH_SAMPLE)) ?? self::DEFAULT_SAMPLE;
    }

    /**
     * The number from 0 to 1 a stored value says; null for anything else
     *
     * Accepts an integer, a finite float, or a string holding a decimal number with surrounding whitespace.
     *
     * @param mixed $value
     * @return float|null
     */
    private function share(mixed $value): ?float
    {
        if (is_string($value)) {
            $value = trim($value);
            if (preg_match(self::DECIMAL, $value) !== 1) {
                return null;
            }
            $value = (float) $value;
        }
        if (is_int($value)) {
            $value = (float) $value;
        }
        if (!is_float($value) || !($value >= 0.0 && $value <= 1.0)) {
            return null;
        }

        return $value;
    }

    /**
     * A whole-number setting as stored, or its default when what is stored lies outside its bounds
     *
     * @param string $setting
     * @param string $path
     * @return int
     */
    private function wholeNumber(string $setting, string $path): int
    {
        return $this->range->value($setting, $this->scopeConfig->getValue($path)) ?? $this->range->default($setting);
    }
}
