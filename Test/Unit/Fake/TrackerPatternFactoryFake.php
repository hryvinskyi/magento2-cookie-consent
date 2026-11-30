<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\TrackerPatternInterface;
use Hryvinskyi\CookieConsent\Api\TrackerPatternFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerPattern;

/**
 * Builds the real tracker pattern, as the container's factory would
 */
class TrackerPatternFactoryFake implements TrackerPatternFactoryInterface
{
    public function create(string $value): TrackerPatternInterface
    {
        return new TrackerPattern($value);
    }
}
