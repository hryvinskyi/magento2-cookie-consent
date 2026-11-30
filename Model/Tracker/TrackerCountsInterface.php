<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

/**
 * How many declared trackers each category has
 */
interface TrackerCountsInterface
{
    /**
     * The number of stored trackers per category code, in one grouped query
     *
     * A category no tracker names is not listed.
     *
     * @return array<string, int> keyed by category code
     */
    public function countByCategory(): array;
}
