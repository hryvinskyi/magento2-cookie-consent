<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;

/**
 * Where consent records are written, at most once per consent id
 */
interface ConsentRecordStoreInterface
{
    /**
     * Write the record unless a record with its consent id exists; either way return what is stored
     *
     * One statement decides, however many callers ask at the same moment: an insert that does nothing when the
     * consent id exists. The record returned is read back from storage, so a caller that lost a race gets the
     * record that won it.
     *
     * @param ConsentRecordInterface $record
     * @return StoredRecord the stored record, and whether this call created it
     */
    public function insertOrFind(ConsentRecordInterface $record): StoredRecord;
}
