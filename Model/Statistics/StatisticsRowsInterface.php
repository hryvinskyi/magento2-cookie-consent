<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Statistics;

/**
 * Reads the two statistics over a range of days
 *
 * @phpstan-type StatisticsRow array{day: string, key: string, count: int}
 * @phpstan-type StoreStatisticsRow array{store_id: int, key: string, count: int}
 */
interface StatisticsRowsInterface
{
    /**
     * The decisions of each day in the range, by method, ordered by day and method
     *
     * @param string $from first day, YYYY-MM-DD
     * @param string $to last day, YYYY-MM-DD
     * @param int|null $storeId one store view; null sums every store view
     * @return list<StatisticsRow> key is the method
     */
    public function decisions(string $from, string $to, ?int $storeId): array;

    /**
     * The grants of each day in the range, by category code, ordered by day and code
     *
     * @param string $from first day, YYYY-MM-DD
     * @param string $to last day, YYYY-MM-DD
     * @param int|null $storeId one store view; null sums every store view
     * @return list<StatisticsRow> key is the category code
     */
    public function grants(string $from, string $to, ?int $storeId): array;

    /**
     * The decisions in the range of each store view, by method, ordered by store view and method
     *
     * One grouped query, whatever the number of store views.
     *
     * @param string $from first day, YYYY-MM-DD
     * @param string $to last day, YYYY-MM-DD
     * @return list<StoreStatisticsRow> key is the method
     */
    public function decisionsPerStore(string $from, string $to): array;
}
