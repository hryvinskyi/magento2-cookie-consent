<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

/**
 * Counts a browser's rule hit report: the hits per rule, the addresses held back, and the sessions that report
 *
 * Internal on purpose: only the hit endpoint counts, after it checked the report. A count never throws and never logs
 * a reported value.
 *
 * @phpstan-import-type HitEntry from HitEntries
 */
interface HitCounterInterface
{
    /**
     * Count a checked report
     *
     * @param int $storeId the store view the report came from
     * @param list<HitEntry> $entries
     * @param string $path the page path as the browser sent it; a page is kept only when it is a path
     * @param bool $first whether this is the first hit report of the browser's session
     * @param float $sample the share of sessions that report, read when the report arrived
     * @return void
     */
    public function count(int $storeId, array $entries, string $path, bool $first, float $sample): void;
}
