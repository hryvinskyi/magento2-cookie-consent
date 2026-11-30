<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionException;

/**
 * Turns a record into its row and a row back into a record
 *
 * A row read back becomes a record through the record factory, so a row that was changed by hand into something a
 * record cannot hold is refused there rather than handed out. A stored source the server does not know reads as
 * unknown, as a decision sent with one does.
 *
 * @phpstan-import-type RecordRow from RecordRowsInterface
 */
class RecordRowMapper
{
    /** The separator the consent cookie joins codes with; the category-code grammar has no `-` */
    private const CODE_SEPARATOR = '-';

    /**
     * @param ConsentRecordFactoryInterface $records
     */
    public function __construct(private readonly ConsentRecordFactoryInterface $records)
    {
    }

    /**
     * The row of a record
     *
     * @param ConsentRecordInterface $record
     * @return RecordRow
     */
    public function toRow(ConsentRecordInterface $record): array
    {
        return [
            'consent_id' => $record->getConsentId(),
            'replaces_id' => $record->getReplacesId(),
            'store_id' => $record->getStoreId(),
            'policy_hash' => $record->getPolicyHash(),
            'revision' => $record->getRevision(),
            'method' => $record->getMethod()->value,
            'granted_codes' => implode(self::CODE_SEPARATOR, $record->getGrantedCodes()),
            'decided_at' => $record->getDecidedAt(),
            'recorded_at' => $record->getRecordedAt(),
            'ip' => $record->getIp(),
            'user_agent' => $record->getUserAgent(),
            'is_test' => $record->isTest() ? 1 : 0,
            'source' => $record->getSource()->value,
            'page' => $record->getPage(),
        ];
    }

    /**
     * The record a row holds
     *
     * @param RecordRow $row
     * @return ConsentRecordInterface
     * @throws InvalidDecisionException
     * @throws InvalidRecordException
     * @throws \UnexpectedValueException when the row names a method that does not exist
     */
    public function toRecord(array $row): ConsentRecordInterface
    {
        $method = DecisionMethod::tryFrom($row['method'])
            ?? throw new \UnexpectedValueException('A stored consent record names an unknown decision method.');

        return $this->records->create(
            $row['consent_id'],
            $row['store_id'],
            $row['policy_hash'],
            $row['revision'],
            $method,
            explode(self::CODE_SEPARATOR, $row['granted_codes']),
            $row['decided_at'],
            $row['recorded_at'],
            $row['user_agent'],
            $row['replaces_id'],
            $row['ip'],
            $row['is_test'] === 1,
            $row['page'],
            DecisionSource::tryFrom($row['source']) ?? DecisionSource::Unknown
        );
    }
}
