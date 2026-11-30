<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;

/**
 * Counts a visitor's browser's report of observed names: by day, store view and state, by page, and the sessions
 * that report
 *
 * Internal on purpose: only the observation endpoint counts, after the inbox took the report, because only a
 * browser says in which consent state it found a name and whether this is its session's first report. What the
 * server's own guard sees is never counted here: it has no state and no session.
 *
 * A count never throws and never logs a reported value.
 */
interface SightingCounterInterface
{
    /**
     * Count a browser's report of names the inbox was just handed
     *
     * Only names the inbox holds as waiting are counted, so a name it refused, declared or ignored adds nothing. A
     * report from a test request adds nothing at all.
     *
     * @param int $storeId the store view the report came from
     * @param list<string> $names at most the first 50 are counted
     * @param StorageKind $kind
     * @param string $path the page path as the browser sent it; a page is counted only when it is a pathname
     * @param ObservationState $state the consent in force when the browser found the names
     * @param bool $first whether this is the first report of the browser's session
     * @return void
     */
    public function count(
        int $storeId,
        array $names,
        StorageKind $kind,
        string $path,
        ObservationState $state,
        bool $first
    ): void;
}
