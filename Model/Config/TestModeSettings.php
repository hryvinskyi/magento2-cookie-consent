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
 * Reads the test mode setting from the default scope, the only scope the settings form offers it in
 */
class TestModeSettings implements TestModeSettingsInterface
{
    public const XML_PATH_TEST_MODE = 'hryvinskyi_cookie_consent/general/test_mode';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    /**
     * @inheritDoc
     */
    public function isOn(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_TEST_MODE);
    }
}
