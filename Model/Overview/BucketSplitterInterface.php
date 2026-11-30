<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Overview;

/**
 * Cuts a period into the buckets of the choices chart
 *
 * Days are the unix seconds of 00:00 UTC. The buckets cover the period without gap or overlap, oldest first.
 */
interface BucketSplitterInterface
{
    /**
     * The buckets of the period
     *
     * @param int $firstDay 00:00 UTC of the period's first day
     * @param int $lastDay 00:00 UTC of the period's last day, not before the first
     * @return list<array{0: int, 1: int}> each bucket's first and last day, as 00:00 UTC
     * @throws \InvalidArgumentException for a day that is not 00:00 UTC, or a period that runs backwards
     */
    public function split(int $firstDay, int $lastDay): array;
}
