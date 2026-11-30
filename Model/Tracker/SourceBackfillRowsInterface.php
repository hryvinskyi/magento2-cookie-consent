<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

/**
 * The stored trackers whose source the backfill decides, and the write of the sources it decided
 */
interface SourceBackfillRowsInterface
{
    /**
     * Every tracker still of the column's default source, "hand"
     *
     * Each with its origin, and whether an observation was declared as it.
     *
     * @return list<array{tracker_id: int, origin: string, observed: bool}>
     */
    public function toFill(): array;

    /**
     * Give these trackers this source
     *
     * @param string $source
     * @param list<int> $trackerIds
     * @return void
     */
    public function fill(string $source, array $trackerIds): void;
}
