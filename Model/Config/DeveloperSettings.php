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
 * Reads the developer settings from the default scope
 */
class DeveloperSettings implements DeveloperSettingsInterface
{
    public const XML_PATH_CONSOLE_LOG = 'hryvinskyi_cookie_consent/developer/console_log';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    /**
     * @inheritDoc
     */
    public function logsToConsole(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_CONSOLE_LOG);
    }
}
