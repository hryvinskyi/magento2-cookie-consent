<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Report\Fake;

use Hryvinskyi\CookieConsent\Model\Config\BrowserReportSettingsInterface;

/**
 * Browser report settings as a test sets them
 */
class BrowserReportSettingsFake implements BrowserReportSettingsInterface
{
    public function __construct(
        public int $clientLimit = 6,
        public int $storeLimit = 120,
        public float $sample = 0.1
    ) {
    }

    public function getClientLimitPerMinute(): int
    {
        return $this->clientLimit;
    }

    public function getStoreLimitPerMinute(): int
    {
        return $this->storeLimit;
    }

    public function getSample(): float
    {
        return $this->sample;
    }
}
