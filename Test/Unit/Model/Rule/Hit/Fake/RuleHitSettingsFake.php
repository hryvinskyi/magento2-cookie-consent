<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake;

use Hryvinskyi\CookieConsent\Model\Config\RuleHitSettingsInterface;

/**
 * Rule hit report limits a test sets
 */
class RuleHitSettingsFake implements RuleHitSettingsInterface
{
    public function __construct(public int $clientLimit = 6, public int $storeLimit = 600)
    {
    }

    public function getClientLimitPerMinute(): int
    {
        return $this->clientLimit;
    }

    public function getStoreLimitPerMinute(): int
    {
        return $this->storeLimit;
    }
}
