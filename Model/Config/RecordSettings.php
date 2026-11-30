<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

use Hryvinskyi\CookieConsent\Model\Client\AddressMode;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the record settings of a store view, and the installation's record retention, from the configuration,
 * defending against values no form checked
 */
class RecordSettings implements RecordSettingsInterface, RecordRetentionInterface
{
    public const XML_PATH_ADDRESS_MODE = 'hryvinskyi_cookie_consent/records/ip_mode';
    public const XML_PATH_CLIENT_LIMIT = 'hryvinskyi_cookie_consent/records/client_limit_per_minute';
    public const XML_PATH_STORE_LIMIT = 'hryvinskyi_cookie_consent/records/store_limit_per_minute';
    public const XML_PATH_RETENTION_DAYS = 'hryvinskyi_cookie_consent/records/retention_days';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param StoredWholeNumberInterface $numbers
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StoredWholeNumberInterface $numbers
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getAddressMode(int $storeId): AddressMode
    {
        $value = $this->value(self::XML_PATH_ADDRESS_MODE, $storeId);

        return (is_string($value) ? AddressMode::tryFrom(trim($value)) : null) ?? AddressMode::Anonymised;
    }

    /**
     * @inheritDoc
     */
    public function getClientLimitPerMinute(int $storeId): int
    {
        return $this->numbers->read(self::XML_PATH_CLIENT_LIMIT, self::MAX_CLIENT_LIMIT, $storeId)
            ?? self::DEFAULT_CLIENT_LIMIT;
    }

    /**
     * @inheritDoc
     */
    public function getStoreLimitPerMinute(int $storeId): int
    {
        return $this->numbers->read(self::XML_PATH_STORE_LIMIT, self::MAX_STORE_LIMIT, $storeId)
            ?? self::DEFAULT_STORE_LIMIT;
    }

    /**
     * @inheritDoc
     *
     * Read at the default scope only: the retention is one for the installation, since the purge runs once for
     * every store view. A value below the floor reads as the default, never as the floor, so a mistyped value
     * keeps more proof rather than less.
     */
    public function getRetentionDays(): int
    {
        $days = $this->numbers->read(self::XML_PATH_RETENTION_DAYS, self::MAX_RETENTION_DAYS);

        return $days !== null && $days >= self::MIN_RETENTION_DAYS ? $days : self::DEFAULT_RETENTION_DAYS;
    }

    /**
     * The raw value of a setting of the store view
     *
     * @param string $path
     * @param int $storeId
     * @return mixed
     */
    private function value(string $path, int $storeId): mixed
    {
        return $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
