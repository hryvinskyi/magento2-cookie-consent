<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

/**
 * Whether test mode is on: a global setting, read from the default scope
 */
interface TestModeSettingsInterface
{
    /**
     * Whether a browser may enter test mode on the storefront
     *
     * @return bool
     */
    public function isOn(): bool;
}
