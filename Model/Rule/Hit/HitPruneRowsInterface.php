<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

/**
 * The deletes a pruning run makes of the rule hit counters, one bounded batch at a time
 */
interface HitPruneRowsInterface
{
    /**
     * Delete up to the limit of rule hit days before the day
     *
     * @param string $day YYYY-MM-DD
     * @param int $limit
     * @return int how many were deleted
     */
    public function deleteHitsBefore(string $day, int $limit): int;

    /**
     * Delete up to the limit of hit report days before the day
     *
     * @param string $day YYYY-MM-DD
     * @param int $limit
     * @return int how many were deleted
     */
    public function deleteReportsBefore(string $day, int $limit): int;

    /**
     * Delete up to the limit of held-back addresses last seen before the day
     *
     * @param string $day YYYY-MM-DD
     * @param int $limit
     * @return int how many were deleted
     */
    public function deleteSeenBefore(string $day, int $limit): int;
}
