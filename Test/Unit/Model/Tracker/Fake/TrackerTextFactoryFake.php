<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake;

use Hryvinskyi\CookieConsent\Api\Data\TrackerTextInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerText;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerTextFactoryInterface;

/**
 * Builds the real text value, as the container would
 */
class TrackerTextFactoryFake implements TrackerTextFactoryInterface
{
    public function create(int $storeId, string $purpose, string $retention): TrackerTextInterface
    {
        return new TrackerText($storeId, $purpose, $retention);
    }
}
