<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;

/**
 * Every catalogue of known trackers the installation has, read as one list
 */
interface KnownTrackerSourcesInterface
{
    /**
     * Every entry of every catalogue that answers, one per storage kind and pattern
     *
     * In pool order, and within a catalogue in its own order; of two entries with the same storage kind and pattern
     * the first is kept. Nothing is kept between calls.
     *
     * @return list<KnownTrackerInterface>
     */
    public function entries(): array;
}
