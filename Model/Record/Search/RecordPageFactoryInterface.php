<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Search;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordPageInterface;

/**
 * Creates the pages of a record search
 */
interface RecordPageFactoryInterface
{
    /**
     * A page of records
     *
     * @param list<ConsentRecordInterface> $records newest first
     * @param int|null $nextBefore the cursor of the next page; null when this one is the last
     * @param int $total
     * @param bool $totalCapped
     * @return RecordPageInterface
     */
    public function create(array $records, ?int $nextBefore, int $total, bool $totalCapped): RecordPageInterface;
}
