<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\DeclaredTrackerInterface;

/**
 * Creates tracker matchers
 *
 * @api
 */
interface TrackerMatcherFactoryInterface
{
    /**
     * A matcher over the declared trackers; of two trackers with the same exact pattern and kind the first wins
     *
     * @param list<DeclaredTrackerInterface> $declared
     * @return TrackerMatcherInterface
     */
    public function create(array $declared): TrackerMatcherInterface;
}
