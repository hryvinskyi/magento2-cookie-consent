<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Records;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;

/**
 * One record as a row of the Records page reads it: facts and codes, never sentences, which the page words
 *
 * `{"consentId": "…", "recordedAt": unix seconds, "decidedAt": unix seconds, "method": a decision method's code,
 * "allowed": [the names of the granted categories beyond the essential one], "revision": n, "storeId": n,
 * "source": a decision source's code, "page": "/path" or "", "test": bool}`. The page path is the visitor's
 * browser's word and is printed as text. The address and the user agent the record keeps are left out: the page
 * shows neither.
 *
 * @phpstan-type RecordRow array{
 *     consentId: string,
 *     recordedAt: int,
 *     decidedAt: int,
 *     method: string,
 *     allowed: list<string>,
 *     revision: int,
 *     storeId: int,
 *     source: string,
 *     page: string,
 *     test: bool
 * }
 */
class RecordRowPresenter
{
    /**
     * @param CategoryNames $categoryNames
     */
    public function __construct(private readonly CategoryNames $categoryNames)
    {
    }

    /**
     * The record as a row
     *
     * @param ConsentRecordInterface $record
     * @return RecordRow
     */
    public function row(ConsentRecordInterface $record): array
    {
        return [
            'consentId' => $record->getConsentId(),
            'recordedAt' => $record->getRecordedAt(),
            'decidedAt' => $record->getDecidedAt(),
            'method' => $record->getMethod()->value,
            'allowed' => $this->categoryNames->allowed($record->getGrantedCodes()),
            'revision' => $record->getRevision(),
            'storeId' => $record->getStoreId(),
            'source' => $record->getSource()->value,
            'page' => $record->getPage(),
            'test' => $record->isTest(),
        ];
    }

    /**
     * Records as rows, in the order given
     *
     * @param list<ConsentRecordInterface> $records
     * @return list<RecordRow>
     */
    public function rows(array $records): array
    {
        return array_map(fn (ConsentRecordInterface $record): array => $this->row($record), $records);
    }
}
