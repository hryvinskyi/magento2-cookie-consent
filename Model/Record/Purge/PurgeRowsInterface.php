<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Purge;

/**
 * The deletes a purge makes, one bounded batch at a time, each in primary-key order
 *
 * Every delete is its own statement; none needs a transaction, since a batch that stops half-way leaves only rows
 * the next batch deletes.
 */
interface PurgeRowsInterface
{
    /**
     * Delete up to the limit of records the server recorded before the moment
     *
     * @param int $before unix seconds; a record recorded at this second or later stays
     * @param int $limit
     * @return int how many were deleted
     */
    public function deleteRecordsBefore(int $before, int $limit): int;

    /**
     * Delete up to the limit of snapshots first stored before the moment that no record of their store names
     *
     * A store's newest snapshot always stays, however old and whether or not a record names it: it is what the
     * store asks today, and the next record may name it.
     *
     * @param int $before unix seconds; a snapshot stored at this second or later stays
     * @param int $limit
     * @return int how many were deleted
     */
    public function deleteOrphanSnapshotsBefore(int $before, int $limit): int;
}
