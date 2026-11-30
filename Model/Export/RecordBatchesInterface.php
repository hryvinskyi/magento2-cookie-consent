<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;

/**
 * Reads the records an export writes, a batch at a time, by keyset on the record id
 *
 * @phpstan-type RecordBatch array{records: list<ConsentRecordInterface>, last: int|null}
 */
interface RecordBatchesInterface
{
    /**
     * The records the query's filters match below its cursor, newest first, and the cursor of the next batch
     *
     * The query's page size does not count; the batch size does. `last` is the lowest record id the batch reached,
     * the next batch's cursor, and null only when nothing matched below the cursor: a record erased while the
     * batch was read is left out of the records and still moves the cursor past it.
     *
     * @param RecordQueryInterface $query
     * @param int $size 1 or more
     * @return RecordBatch
     */
    public function batch(RecordQueryInterface $query, int $size): array;
}
