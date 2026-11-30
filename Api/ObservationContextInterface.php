<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;

/**
 * What an advisor may look up about an observation besides the observation itself
 *
 * An advisor that estimates needs examples of how this store already classified similar names; it gets them here,
 * never through another class of this module.
 *
 * @api
 */
interface ObservationContextInterface
{
    /**
     * Declared trackers of the observation's storage kind whose pattern starts like the observed name
     *
     * A tracker qualifies when the literal part of its pattern (what precedes the first wildcard; all of an exact
     * pattern) shares at least its first three characters with the name. Longest shared beginning first, then the
     * pattern byte by byte. One indexed query; the trackers carry no texts.
     *
     * @param ObservationInterface $observation
     * @param int $limit how many at most; 0 or less returns none
     * @return list<TrackerInterface>
     */
    public function similarTrackers(ObservationInterface $observation, int $limit = 5): array;
}
