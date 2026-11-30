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
 * The writes that count a browser's report: per day, per page, and the sessions that report
 *
 * Each method is one statement that adds to a count or starts it, so two reports at the same moment never lose one
 * another's count, and none opens a transaction. A name is compared byte by byte, case included, and only a name the
 * inbox holds as waiting is counted: a name it never stored, and a declared or ignored one, add nothing.
 */
interface SightingCountsInterface
{
    /**
     * Add the weight to the day's count of each waiting name, for the store view and the state
     *
     * @param StorageKind $kind
     * @param list<string> $names at least one
     * @param string $day YYYY-MM-DD, a UTC date
     * @param int $storeId
     * @param ObservationState $state
     * @param int $weight 1 or more
     * @return void
     */
    public function addDays(
        StorageKind $kind,
        array $names,
        string $day,
        int $storeId,
        ObservationState $state,
        int $weight
    ): void;

    /**
     * Add the weight to the page's count of each waiting name; a page new to a name is kept while it has fewer pages
     *
     * A name's count of the page grows and its last day moves on; a page the name was not seen on before is started
     * only while the name has fewer pages than the most, and is dropped otherwise.
     *
     * @param StorageKind $kind
     * @param list<string> $names at least one
     * @param string $path a pathname, not empty
     * @param string $day YYYY-MM-DD, a UTC date
     * @param int $weight 1 or more
     * @param int $maxPages the most pages a name keeps
     * @return void
     */
    public function addPages(
        StorageKind $kind,
        array $names,
        string $path,
        string $day,
        int $weight,
        int $maxPages
    ): void;

    /**
     * Add the weight to the day's count of browser sessions that reported anything on the store view
     *
     * @param string $day YYYY-MM-DD, a UTC date
     * @param int $storeId
     * @param int $weight 1 or more
     * @return void
     */
    public function addReport(string $day, int $storeId, int $weight): void;
}
