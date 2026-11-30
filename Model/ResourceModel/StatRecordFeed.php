<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Model\Statistics\RecordFeedInterface;
use Magento\Framework\App\ResourceConnection;

/**
 * Reads the record table for the statistics on the default connection: the columns a count needs, never the
 * address, the user agent or the consent id
 *
 * A read walks the primary key upwards from the id given. The server's time is read in unix seconds through
 * `UNIX_TIMESTAMP` on the connection's UTC session, as the record table writes it.
 *
 * @phpstan-import-type FeedRow from RecordFeedInterface
 */
class StatRecordFeed implements RecordFeedInterface
{
    private const UNREADABLE = 'The consent record column "%s" does not hold a value of its type.';

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @inheritDoc
     */
    public function after(int $recordId, int $limit): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(
                $this->resource->getTableName(Record::TABLE),
                [
                    Record::RECORD_ID,
                    Record::STORE_ID,
                    Record::METHOD,
                    Record::GRANTED_CODES,
                    Record::RECORDED_AT => 'UNIX_TIMESTAMP(' . Record::RECORDED_AT . ')',
                    Record::IS_TEST,
                ]
            )
            ->where(Record::RECORD_ID . ' > ?', $recordId)
            ->order(Record::RECORD_ID)
            ->limit($limit);

        $records = [];
        foreach ($connection->fetchAll($select) as $row) {
            $records[] = [
                'record_id' => $this->number($row, Record::RECORD_ID),
                'store_id' => $this->number($row, Record::STORE_ID),
                'method' => $this->text($row, Record::METHOD),
                'granted_codes' => $this->text($row, Record::GRANTED_CODES),
                'recorded_at' => $this->number($row, Record::RECORDED_AT),
                'is_test' => $this->number($row, Record::IS_TEST) === 1,
            ];
        }

        return $records;
    }

    /**
     * A text column
     *
     * @param mixed $row a row as the connection returned it
     * @param string $column
     * @return string
     */
    private function text(mixed $row, string $column): string
    {
        $value = is_array($row) ? $row[$column] ?? null : null;
        if (!is_string($value)) {
            throw new \UnexpectedValueException(sprintf(self::UNREADABLE, $column));
        }

        return $value;
    }

    /**
     * A whole-number column
     *
     * @param mixed $row a row as the connection returned it
     * @param string $column
     * @return int
     */
    private function number(mixed $row, string $column): int
    {
        $value = is_array($row) ? $row[$column] ?? null : null;
        if (is_int($value)) {
            return $value;
        }
        if (!is_string($value) || !ctype_digit($value)) {
            throw new \UnexpectedValueException(sprintf(self::UNREADABLE, $column));
        }

        return (int) $value;
    }
}
