<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Visit;

/**
 * Reads the visit counts over a range of days
 *
 * @phpstan-type VisitDayRow array{day: string, kind: string, visits: int}
 * @phpstan-type VisitStoreRow array{store_id: int, kind: string, visits: int}
 */
interface VisitRowsInterface
{
    /**
     * The visits of each day in the range, by kind, ordered by day and kind
     *
     * @param string $from first day, YYYY-MM-DD
     * @param string $to last day, YYYY-MM-DD
     * @param int|null $storeId one store view; null sums every store view
     * @return list<VisitDayRow>
     */
    public function perDay(string $from, string $to, ?int $storeId): array;

    /**
     * The visits in the range of each store view, by kind, ordered by store view and kind
     *
     * @param string $from first day, YYYY-MM-DD
     * @param string $to last day, YYYY-MM-DD
     * @return list<VisitStoreRow>
     */
    public function perStore(string $from, string $to): array;
}
