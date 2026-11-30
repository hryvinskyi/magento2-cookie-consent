<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\TrackerMatcherInterface;

/**
 * The matcher over every declared tracker, as the inbox's reporter and the cookie guard ask it on every call
 */
interface DeclaredMatcherInterface
{
    /**
     * The matcher over the declared trackers
     *
     * @return TrackerMatcherInterface
     */
    public function matcher(): TrackerMatcherInterface;
}
