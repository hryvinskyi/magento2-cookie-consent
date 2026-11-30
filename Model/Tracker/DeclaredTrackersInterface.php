<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\DeclaredTrackerInterface;

/**
 * Every stored tracker as a tracker matcher needs it
 */
interface DeclaredTrackersInterface
{
    /**
     * Every stored tracker's pattern, storage kind, category code and required flag, read in one query, no texts
     *
     * Nothing is kept between calls: whoever reads it on a hot path caches it.
     *
     * @return list<DeclaredTrackerInterface> in the order the trackers were stored
     */
    public function all(): array;
}
