<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake;

use Hryvinskyi\CookieConsent\Model\Html\GateSettingsInterface;

/**
 * The script guard setting it was given, for every store
 */
class GateSettingsFake implements GateSettingsInterface
{
    public function __construct(public bool $scriptGuard = true)
    {
    }

    public function guardsCreatedScripts(int $storeId): bool
    {
        return $this->scriptGuard;
    }
}
