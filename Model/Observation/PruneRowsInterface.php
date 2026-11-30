<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

/**
 * The deletes a pruning run makes, one bounded batch at a time
 */
interface PruneRowsInterface
{
    /**
     * Delete up to the limit of waiting rows last seen before the day
     *
     * @param string $day YYYY-MM-DD
     * @param int $limit
     * @return int how many were deleted
     */
    public function deleteWaitingSeenBefore(string $day, int $limit): int;

    /**
     * Delete up to the limit of declared rows decided before the time, whose tracker is gone or reviewed
     *
     * A declared row whose tracker still waits for a person's review is kept: it is what undoing that tracker
     * returns to. A declared row decided at or after the time is kept: the inbox lists who added it. A row that
     * carries no decision time was declared before decisions were stamped, and counts as decided long ago.
     *
     * @param string $decidedBefore a UTC date and time, YYYY-MM-DD HH:MM:SS
     * @param int $limit
     * @return int how many were deleted
     */
    public function deleteServedDeclared(string $decidedBefore, int $limit): int;
}
