<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Statistics;

/**
 * The consent records as the statistics count them: in record id order, only what a count needs, nothing personal
 *
 * Test records are in the feed, flagged, so the watermark moves past them; the statistics never count them.
 *
 * @phpstan-type FeedRow array{
 *     record_id: int,
 *     store_id: int,
 *     method: string,
 *     granted_codes: string,
 *     recorded_at: int,
 *     is_test: bool
 * }
 */
interface RecordFeedInterface
{
    /**
     * Up to the limit of records with an id above the one given, in ascending id order
     *
     * The read joins the transaction the default connection is in. When it is the transaction's first plain read,
     * it sees what was committed when it ran, after the watermark's claim made any other counting batch finish.
     *
     * @param int $recordId
     * @param int $limit
     * @return list<FeedRow> granted codes joined by `-`, recorded_at in unix seconds
     */
    public function after(int $recordId, int $limit): array;
}
