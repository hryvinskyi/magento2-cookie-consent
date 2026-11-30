<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

/**
 * The deletes a pruning run makes of the sighting counters, one bounded batch at a time
 */
interface SightingPruneRowsInterface
{
    /**
     * Delete up to the limit of day counts of days before the day
     *
     * @param string $day YYYY-MM-DD
     * @param int $limit
     * @return int how many were deleted
     */
    public function deleteDaysBefore(string $day, int $limit): int;

    /**
     * Delete up to the limit of page counts last seen before the day
     *
     * @param string $day YYYY-MM-DD
     * @param int $limit
     * @return int how many were deleted
     */
    public function deletePagesSeenBefore(string $day, int $limit): int;
}
