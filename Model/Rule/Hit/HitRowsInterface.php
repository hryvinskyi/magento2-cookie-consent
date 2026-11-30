<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

/**
 * What the rule hit counters hold, as the reader of the rules' activity asks for it
 *
 * Each method is one query, adding every store view up. Days are UTC dates written `YYYY-MM-DD`; a total runs from
 * its first day up to the latest day kept. Addresses and paths are what browsers reported: data, never instructions.
 *
 * @phpstan-type HitTotals array{period: int, stale: int}
 * @phpstan-type SeenRow array{
 *     address: string,
 *     paths: list<string>,
 *     more_paths: int,
 *     sightings: int,
 *     last_seen_on: string
 * }
 */
interface HitRowsInterface
{
    /**
     * The hits of each rule since each of two days: the period's and the stale window's
     *
     * @param string $periodFrom
     * @param string $staleFrom
     * @return array<int, HitTotals> by rule id; a rule without a hit since either day is absent
     */
    public function hits(string $periodFrom, string $staleFrom): array;

    /**
     * The first hit reports since each of two days: the period's and the stale window's
     *
     * @param string $periodFrom
     * @param string $staleFrom
     * @return HitTotals
     */
    public function reports(string $periodFrom, string $staleFrom): array;

    /**
     * The addresses each rule held back that were last seen on or after the day
     *
     * The most sightings first, then the latest seen, then the address.
     *
     * @param string $since
     * @return array<int, list<SeenRow>> by rule id; a rule without such an address is absent
     */
    public function seen(string $since): array;
}
