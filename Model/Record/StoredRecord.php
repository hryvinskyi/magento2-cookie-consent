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
 * What the record store holds under a consent id after a write was asked for, and whether that call wrote it
 *
 * The store only reports. Whether a record that was already there is an honest replay or a conflict is the
 * caller's decision, made with ConsentRecordInterface::sameDecisionAs().
 */
class StoredRecord
{
    /**
     * @param ConsentRecordInterface $record
     * @param bool $created
     */
    public function __construct(
        private readonly ConsentRecordInterface $record,
        private readonly bool $created
    ) {
    }

    /**
     * The record stored under the consent id, read back from storage
     *
     * @return ConsentRecordInterface
     */
    public function getRecord(): ConsentRecordInterface
    {
        return $this->record;
    }

    /**
     * Whether this call wrote it; false when a record with the consent id was there already
     *
     * @return bool
     */
    public function isCreated(): bool
    {
        return $this->created;
    }
}
