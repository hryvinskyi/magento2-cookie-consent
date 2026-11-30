<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

use Hryvinskyi\CookieConsent\Api\ConsentRecordRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentIdGrammar;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Reads and deletes stored consent records by consent id
 *
 * A malformed id is answered as not found before any query. The message names no id: the id may be whatever a
 * caller sent.
 */
class ConsentRecordRepository implements ConsentRecordRepositoryInterface
{
    /**
     * @param RecordRowsInterface $rows
     * @param RecordRowMapper $mapper
     * @param ConsentIdGrammar $consentIds
     */
    public function __construct(
        private readonly RecordRowsInterface $rows,
        private readonly RecordRowMapper $mapper,
        private readonly ConsentIdGrammar $consentIds
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getByConsentId(string $consentId): ConsentRecordInterface
    {
        $row = $this->consentIds->isValid($consentId) ? $this->rows->find($consentId) : null;
        if ($row === null) {
            throw new NoSuchEntityException(__('No consent record is stored under this consent id.'));
        }

        return $this->mapper->toRecord($row);
    }

    /**
     * @inheritDoc
     */
    public function deleteByConsentId(string $consentId): void
    {
        if (!$this->consentIds->isValid($consentId) || !$this->rows->remove($consentId)) {
            throw new NoSuchEntityException(__('No consent record is stored under this consent id.'));
        }
    }
}
