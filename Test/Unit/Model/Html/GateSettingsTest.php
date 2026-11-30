<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Html;

use Hryvinskyi\CookieConsent\Model\Html\GateSettings;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use PHPUnit\Framework\TestCase;

/**
 * The script guard setting is read in the store's scope, and only a set flag turns it on
 */
class GateSettingsTest extends TestCase
{
    public function testTheScriptGuardSettingIsReadForTheStore(): void
    {
        $config = new ScopeConfigFake([GateSettings::XML_PATH_SCRIPT_GUARD => '1']);

        self::assertTrue((new GateSettings($config))->guardsCreatedScripts(4));
        self::assertSame([['hryvinskyi_cookie_consent/gate/script_guard', 'store', 4]], $config->reads);
    }

    public function testAnUnsetOrZeroValueLeavesItOff(): void
    {
        self::assertFalse((new GateSettings(new ScopeConfigFake()))->guardsCreatedScripts(1));
        self::assertFalse(
            (new GateSettings(new ScopeConfigFake([GateSettings::XML_PATH_SCRIPT_GUARD => '0'])))
                ->guardsCreatedScripts(1)
        );
    }
}
