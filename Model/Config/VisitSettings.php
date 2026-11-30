<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Reads the visit counting settings from the default scope, defending against values no form checked
 */
class VisitSettings implements VisitSettingsInterface
{
    public const XML_PATH_COUNT_VISITS = 'hryvinskyi_cookie_consent/statistics/count_visits';
    public const XML_PATH_CLIENT_LIMIT = 'hryvinskyi_cookie_consent/statistics/client_limit_per_minute';
    public const XML_PATH_STORE_LIMIT = 'hryvinskyi_cookie_consent/statistics/store_limit_per_minute';

    private const MAX_CLIENT_LIMIT = 1000;
    private const MAX_STORE_LIMIT = 100000;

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
    public function isCounting(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_COUNT_VISITS);
    }

    /**
     * @inheritDoc
     */
    public function getClientLimitPerMinute(): int
    {
        return $this->numbers->read(self::XML_PATH_CLIENT_LIMIT, self::MAX_CLIENT_LIMIT) ?? self::DEFAULT_CLIENT_LIMIT;
    }

    /**
     * @inheritDoc
     */
    public function getStoreLimitPerMinute(): int
    {
        return $this->numbers->read(self::XML_PATH_STORE_LIMIT, self::MAX_STORE_LIMIT) ?? self::DEFAULT_STORE_LIMIT;
    }
}
