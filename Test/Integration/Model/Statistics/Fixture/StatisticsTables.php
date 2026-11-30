<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture;

use Hryvinskyi\CookieConsent\Model\ResourceModel\Record;
use Hryvinskyi\CookieConsent\Model\ResourceModel\StatTables;
use Hryvinskyi\CookieConsent\Model\ResourceModel\StatWatermark;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * Writes and reads the record table, the two statistics tables and the watermark table as they are stored,
 * bypassing the module's own code, so a test can choose every time and undo everything it wrote
 */
class StatisticsTables
{
    /** A policy hash; the record table names no snapshot by key */
    public const HASH = 'b3f1c2d4e5b6978812ab34cd56ef7890a1b2c3d4e5f60718293a4b5c6d7e8f90';

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * Insert a record with the time the test chooses, committed at once outside a transaction
     *
     * @param int $storeId
     * @param int $recordedAt unix seconds
     * @param string $method
     * @param string $codes the granted codes joined by `-`
     * @param bool $test whether the record is a test record
     * @return int the record id
     */
    public function insertRecord(int $storeId, int $recordedAt, string $method, string $codes, bool $test = false): int
    {
        $connection = $this->connection();
        $connection->query(
            sprintf(
                'INSERT INTO %s (consent_id, store_id, policy_hash, revision, method, granted_codes, decided_at,'
                . ' recorded_at, ip, user_agent, is_test) VALUES (?, ?, ?, 1, ?, ?, ?, FROM_UNIXTIME(?), NULL, ?, ?)',
                $connection->quoteIdentifier($this->table(Record::TABLE))
            ),
            [
                $this->newId(),
                $storeId,
                self::HASH,
                $method,
                $codes,
                $recordedAt,
                $recordedAt,
                'integration test',
                $test ? 1 : 0,
            ]
        );

        return $this->lastInsertId($connection);
    }

    /**
     * Delete these records
     *
     * @param list<int> $recordIds
     * @return void
     */
    public function deleteRecords(array $recordIds): void
    {
        if ($recordIds !== []) {
            $this->connection()->delete($this->table(Record::TABLE), [Record::RECORD_ID . ' IN (?)' => $recordIds]);
        }
    }

    /**
     * The highest record id stored; 0 when the table is empty
     *
     * @return int
     */
    public function maxRecordId(): int
    {
        $connection = $this->connection();
        $max = $connection->fetchOne(
            $connection->select()->from($this->table(Record::TABLE), ['max' => 'MAX(' . Record::RECORD_ID . ')'])
        );

        return is_numeric($max) ? (int) $max : 0;
    }

    /**
     * Insert a statistics row directly
     *
     * @param string $table StatTables::DECISION_TABLE or StatTables::GRANT_TABLE
     * @param string $day
     * @param int $storeId
     * @param string $key method or category code
     * @param int $count
     * @return void
     */
    public function insertStat(string $table, string $day, int $storeId, string $key, int $count): void
    {
        $decisions = $table === StatTables::DECISION_TABLE;
        $this->connection()->insert($this->table($table), [
            StatTables::DAY => $day,
            StatTables::STORE_ID => $storeId,
            ($decisions ? StatTables::METHOD : StatTables::CATEGORY_CODE) => $key,
            ($decisions ? StatTables::DECISIONS : StatTables::GRANTS) => $count,
        ]);
    }

    /**
     * The decisions stored for a store, `day|method` → count, in key order
     *
     * @param int $storeId
     * @return array<string, int>
     */
    public function decisions(int $storeId): array
    {
        return $this->rows(StatTables::DECISION_TABLE, StatTables::METHOD, StatTables::DECISIONS, $storeId);
    }

    /**
     * The grants stored for a store, `day|code` → count, in key order
     *
     * @param int $storeId
     * @return array<string, int>
     */
    public function grants(int $storeId): array
    {
        return $this->rows(StatTables::GRANT_TABLE, StatTables::CATEGORY_CODE, StatTables::GRANTS, $storeId);
    }

    /**
     * Delete every statistics row of these stores
     *
     * @param list<int> $storeIds
     * @return void
     */
    public function deleteStats(array $storeIds): void
    {
        foreach ([StatTables::DECISION_TABLE, StatTables::GRANT_TABLE] as $table) {
            $this->connection()->delete($this->table($table), [StatTables::STORE_ID . ' IN (?)' => $storeIds]);
        }
    }

    /**
     * The watermark table's rows, every column as stored, in key order
     *
     * @return list<array<string, mixed>>
     */
    public function watermarkRows(): array
    {
        $connection = $this->connection();
        $rows = [];
        foreach ($connection->fetchAll(
            $connection->select()->from($this->table(StatWatermark::TABLE))->order(StatWatermark::CODE)
        ) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $typed = [];
            foreach ($row as $column => $value) {
                $typed[(string) $column] = $value;
            }
            $rows[] = $typed;
        }

        return $rows;
    }

    /**
     * Put the watermark table back exactly as it was: every row is deleted and the saved rows are inserted again
     *
     * @param list<array<string, mixed>> $rows what watermarkRows() returned before the test
     * @return void
     */
    public function restoreWatermark(array $rows): void
    {
        $connection = $this->connection();
        $table = $this->table(StatWatermark::TABLE);
        $connection->delete($table);
        foreach ($rows as $row) {
            $connection->insert($table, $row);
        }
    }

    /**
     * Set the statistics watermark, creating its row when there is none
     *
     * @param int $recordId
     * @return void
     */
    public function setWatermark(int $recordId): void
    {
        $this->connection()->insertOnDuplicate(
            $this->table(StatWatermark::TABLE),
            [StatWatermark::CODE => StatWatermark::STATISTICS, StatWatermark::RECORD_ID => $recordId],
            [StatWatermark::RECORD_ID]
        );
    }

    /**
     * The statistics watermark as stored; null when its row does not exist
     *
     * @return int|null
     */
    public function watermark(): ?int
    {
        $connection = $this->connection();
        $value = $connection->fetchOne(
            $connection->select()
                ->from($this->table(StatWatermark::TABLE), [StatWatermark::RECORD_ID])
                ->where(StatWatermark::CODE . ' = ?', StatWatermark::STATISTICS)
        );

        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * The watermark table's name, with the installation's prefix
     *
     * @return string
     */
    public function watermarkTable(): string
    {
        return $this->table(StatWatermark::TABLE);
    }

    /**
     * The default connection
     *
     * @return AdapterInterface
     */
    public function connection(): AdapterInterface
    {
        return $this->resource->getConnection();
    }

    /**
     * Counts of one statistics table for a store
     *
     * @param string $table
     * @param string $keyColumn
     * @param string $countColumn
     * @param int $storeId
     * @return array<string, int>
     */
    private function rows(string $table, string $keyColumn, string $countColumn, int $storeId): array
    {
        $connection = $this->connection();
        $rows = [];
        foreach ($connection->fetchAll(
            $connection->select()
                ->from($this->table($table), [StatTables::DAY, $keyColumn, $countColumn])
                ->where(StatTables::STORE_ID . ' = ?', $storeId)
                ->order([StatTables::DAY, $keyColumn])
        ) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $day = $row[StatTables::DAY] ?? '';
            $key = $row[$keyColumn] ?? '';
            $count = $row[$countColumn] ?? 0;
            $rows[(is_string($day) ? $day : '') . '|' . (is_string($key) ? $key : '')] =
                is_numeric($count) ? (int) $count : 0;
        }

        return $rows;
    }

    /**
     * The id the connection's last insert generated
     *
     * @param AdapterInterface $connection
     * @return int
     */
    private function lastInsertId(AdapterInterface $connection): int
    {
        $id = $connection->fetchOne('SELECT LAST_INSERT_ID()');

        return is_numeric($id) ? (int) $id : 0;
    }

    /**
     * A table's name with the installation's prefix
     *
     * @param string $table
     * @return string
     */
    private function table(string $table): string
    {
        return $this->resource->getTableName($table);
    }

    /**
     * A new lower-case UUID v4
     *
     * @return string
     */
    private function newId(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12)
        );
    }
}
