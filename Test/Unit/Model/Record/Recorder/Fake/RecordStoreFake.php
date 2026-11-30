<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecordStoreInterface;
use Hryvinskyi\CookieConsent\Model\Record\StoredRecord;

/**
 * Keeps the first record written under each consent id, as the real store's insert does
 */
class RecordStoreFake implements ConsentRecordStoreInterface
{
    /**
     * @var array<string, ConsentRecordInterface>
     */
    public array $rows = [];

    /**
     * Every record a write was asked for, in order
     *
     * @var list<ConsentRecordInterface>
     */
    public array $asked = [];

    public function insertOrFind(ConsentRecordInterface $record): StoredRecord
    {
        $this->asked[] = $record;
        $id = $record->getConsentId();
        if (isset($this->rows[$id])) {
            return new StoredRecord($this->rows[$id], false);
        }
        $this->rows[$id] = $record;

        return new StoredRecord($record, true);
    }
}
