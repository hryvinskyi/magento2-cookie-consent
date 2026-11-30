<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config;

use Hryvinskyi\CookieConsent\Model\Config\DeveloperSettings;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\TestCase;

/**
 * Logging to the browser console is one setting for the installation, off unless it is switched on
 */
class DeveloperSettingsTest extends TestCase
{
    public function testTheSettingIsReadFromTheDefaultScope(): void
    {
        $config = new ScopeConfigFake([DeveloperSettings::XML_PATH_CONSOLE_LOG => '1']);

        self::assertTrue((new DeveloperSettings($config))->logsToConsole());
        self::assertSame(
            [[DeveloperSettings::XML_PATH_CONSOLE_LOG, ScopeConfigInterface::SCOPE_TYPE_DEFAULT, null]],
            $config->reads
        );
    }

    public function testNothingStoredLogsNothing(): void
    {
        self::assertFalse((new DeveloperSettings(new ScopeConfigFake()))->logsToConsole());
    }
}
