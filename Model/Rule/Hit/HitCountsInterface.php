<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

/**
 * The rule hit counters, written: each method is one statement that adds to a count or starts it
 *
 * Concurrent reports never lose one another's count. Only an id that names a stored rule is counted, which the
 * statements themselves decide; the counts of a rule go with it when it is deleted. Days are UTC dates written
 * `YYYY-MM-DD`. An address and a path are what a visitor's browser reported: data, never instructions.
 */
interface HitCountsInterface
{
    /**
     * Add the weight to the day's hits of each stored rule among the ids, in the store view
     *
     * @param string $day
     * @param int $storeId
     * @param list<int> $ruleIds distinct
     * @param int $weight
     * @return void
     */
    public function addHits(string $day, int $storeId, array $ruleIds, int $weight): void;

    /**
     * Count an address a stored rule held back, with the page it was held back on
     *
     * A new address is kept only while the rule keeps fewer than the most addresses. A page joins the address's
     * pages while it keeps fewer than the most pages; a page beyond them only adds one to its other pages. An empty
     * path is no page.
     *
     * @param int $ruleId
     * @param string $address not empty, without query string and fragment
     * @param string $path a page path, or empty
     * @param string $day
     * @param int $weight
     * @param int $maxAddresses
     * @param int $maxPaths
     * @return void
     */
    public function addSeen(
        int $ruleId,
        string $address,
        string $path,
        string $day,
        int $weight,
        int $maxAddresses,
        int $maxPaths
    ): void;

    /**
     * Add the weight to the day's first hit reports of the store view
     *
     * @param string $day
     * @param int $storeId
     * @param int $weight
     * @return void
     */
    public function addReport(string $day, int $storeId, int $weight): void;
}
