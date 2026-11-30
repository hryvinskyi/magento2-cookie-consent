<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;

/**
 * The share of an observed name's sightings, and what it is a share of
 *
 * The basis is the visits of the period when visits were counted the whole period, and otherwise the browser
 * sessions that reported anything in it. A share never divides by zero: a period without a count of its basis gives
 * every name a share of 0. Sightings and their basis are estimates scaled alike and may cross, so a share is never
 * more than the whole.
 *
 * @phpstan-type Whole array{basis: ShareBasis, whole: int}
 */
class SightingShare
{
    /**
     * The basis of a period's shares and its size
     *
     * @param bool $visitsCountedThroughout whether visits were counted the whole period
     * @param int $visits the visits of the period
     * @param int $reports the sessions that reported anything in the period
     * @return Whole
     */
    public function whole(bool $visitsCountedThroughout, int $visits, int $reports): array
    {
        return $visitsCountedThroughout
            ? ['basis' => ShareBasis::Visits, 'whole' => max(0, $visits)]
            : ['basis' => ShareBasis::Reports, 'whole' => max(0, $reports)];
    }

    /**
     * The sightings as a share of the whole, from 0 to 1
     *
     * @param int $sightings
     * @param int $whole
     * @return float
     */
    public function share(int $sightings, int $whole): float
    {
        if ($whole <= 0 || $sightings <= 0) {
            return 0.0;
        }

        return min(1.0, $sightings / $whole);
    }
}
