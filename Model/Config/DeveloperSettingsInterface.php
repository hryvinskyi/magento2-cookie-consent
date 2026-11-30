<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

/**
 * The settings for a developer looking at a store, one value for the installation
 */
interface DeveloperSettingsInterface
{
    /**
     * Whether the storefront script writes each decision it takes to the browser console
     *
     * @return bool
     */
    public function logsToConsole(): bool;
}
