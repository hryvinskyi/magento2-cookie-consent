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
 * Writes a record at most once per consent id, and reports what is stored
 *
 * The insert does nothing when the consent id exists, and the unique key on the consent id makes that one
 * statement the decision, whichever of two callers asking at the same moment arrives first: the second waits for
 * the first and then finds its row. A select before the insert would decide nothing, since two callers with the
 * same new id would both find nothing. The row is then read back with a lock, so the record returned is the one
 * stored even when the caller's transaction began before another connection committed it.
 */
class ConsentRecordStore implements ConsentRecordStoreInterface
{
    /**
     * @param RecordRowsInterface $rows
     * @param RecordRowMapper $mapper
     * @param StoredRecordFactory $storedRecords
     */
    public function __construct(
        private readonly RecordRowsInterface $rows,
        private readonly RecordRowMapper $mapper,
        private readonly StoredRecordFactory $storedRecords
    ) {
    }

    /**
     * @inheritDoc
     */
    public function insertOrFind(ConsentRecordInterface $record): StoredRecord
    {
        $created = $this->rows->insertUnlessPresent($this->mapper->toRow($record));
        $row = $this->rows->find($record->getConsentId(), true)
            ?? throw new \LogicException('A consent record row is gone right after its insert.');

        return $this->storedRecords->create([
            'record' => $this->mapper->toRecord($row),
            'created' => $created,
        ]);
    }
}
