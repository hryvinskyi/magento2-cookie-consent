<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake;

use Hryvinskyi\CookieConsent\Model\Config\VisitSettingsInterface;

/**
 * Visit counting settings as a test sets them
 */
class VisitSettingsFake implements VisitSettingsInterface
{
    public function __construct(
        public bool $counting = true,
        public int $clientLimit = 6,
        public int $storeLimit = 600
    ) {
    }

    public function isCounting(): bool
    {
        return $this->counting;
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
