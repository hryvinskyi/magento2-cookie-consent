<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\TrackerMatcherFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerMatcherInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerMatcher;

/**
 * Builds the real tracker matcher, as the container's factory would
 */
class TrackerMatcherFactoryFake implements TrackerMatcherFactoryInterface
{
    public function create(array $declared): TrackerMatcherInterface
    {
        return new TrackerMatcher($declared);
    }
}
