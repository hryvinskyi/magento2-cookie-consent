<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Purge\Fixture;

use Hryvinskyi\CookieConsent\Model\ResourceModel\Record;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Snapshot;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * Writes records and snapshots with the times a test chooses, and tells which are still there, bypassing the
 * module's own code
 */
class PurgeTables
{
    private const DAY = 86400;

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * Insert a record the server recorded the given number of days ago
     *
     * @param int $storeId
     * @param int $daysAgo
     * @param string $hash the policy hash it names
     * @return int the record id
     */
    public function insertRecord(int $storeId, int $daysAgo, string $hash): int
    {
        $connection = $this->connection();
        $recordedAt = time() - $daysAgo * self::DAY;
        $connection->query(
            sprintf(
                'INSERT INTO %s (consent_id, store_id, policy_hash, revision, method, granted_codes, decided_at,'
                . ' recorded_at, ip, user_agent) VALUES (?, ?, ?, 1, ?, ?, ?, FROM_UNIXTIME(?), NULL, ?)',
                $connection->quoteIdentifier($this->table(Record::TABLE))
            ),
            [$this->newId(), $storeId, $hash, 'accept_all', 'necessary', $recordedAt, $recordedAt, 'integration test']
        );

        return $this->lastInsertId($connection);
    }

    /**
     * Insert a snapshot first stored the given number of days ago
     *
     * @param int $storeId
     * @param int $daysAgo
     * @param string $hash
     * @return int the snapshot id
     */
    public function insertSnapshot(int $storeId, int $daysAgo, string $hash): int
    {
        $connection = $this->connection();
        $connection->query(
            sprintf(
                'INSERT INTO %s (store_id, hash, revision, document, created_at) VALUES (?, ?, 1, ?, FROM_UNIXTIME(?))',
                $connection->quoteIdentifier($this->table(Snapshot::TABLE))
            ),
            [$storeId, $hash, '{"test":true}', time() - $daysAgo * self::DAY]
        );

        return $this->lastInsertId($connection);
    }

    /**
     * Whether the record is still stored
     *
     * @param int $recordId
     * @return bool
     */
    public function hasRecord(int $recordId): bool
    {
        return $this->has(Record::TABLE, Record::RECORD_ID, $recordId);
    }

    /**
     * Whether the snapshot is still stored
     *
     * @param int $snapshotId
     * @return bool
     */
    public function hasSnapshot(int $snapshotId): bool
    {
        return $this->has(Snapshot::TABLE, Snapshot::SNAPSHOT_ID, $snapshotId);
    }

    /**
     * Whether a default-scope configuration row exists for the path, and its value
     *
     * @param string $path
     * @return array{exists: bool, value: string|null}
     */
    public function defaultConfig(string $path): array
    {
        $connection = $this->connection();
        $row = $connection->fetchRow(
            $connection->select()
                ->from($this->table('core_config_data'), ['value'])
                ->where('scope = ?', 'default')
                ->where('scope_id = ?', 0)
                ->where('path = ?', $path)
        );
        if (!is_array($row)) {
            return ['exists' => false, 'value' => null];
        }
        $value = $row['value'] ?? null;

        return ['exists' => true, 'value' => is_scalar($value) ? (string) $value : null];
    }

    /**
     * Put a default-scope configuration row back as defaultConfig() saw it: delete it when there was none, else
     * write its value back, a null value included
     *
     * @param string $path
     * @param array{exists: bool, value: string|null} $before
     * @return void
     */
    public function restoreDefaultConfig(string $path, array $before): void
    {
        $connection = $this->connection();
        $table = $this->table('core_config_data');
        if (!$before['exists']) {
            $connection->delete($table, ['scope = ?' => 'default', 'scope_id = ?' => 0, 'path = ?' => $path]);

            return;
        }
        $connection->insertOnDuplicate(
            $table,
            ['scope' => 'default', 'scope_id' => 0, 'path' => $path, 'value' => $before['value']],
            ['value']
        );
    }

    /**
     * A 64-character hash made of the given text, so each test names its own
     *
     * @param string $text
     * @return string
     */
    public function hash(string $text): string
    {
        return hash('sha256', $text);
    }

    /**
     * Whether a row with this key exists
     *
     * @param string $table
     * @param string $key
     * @param int $id
     * @return bool
     */
    private function has(string $table, string $key, int $id): bool
    {
        $connection = $this->connection();

        return $connection->fetchCol(
            $connection->select()->from($this->table($table), [$key])->where($key . ' = ?', $id)
        ) !== [];
    }

    /**
     * The default connection
     *
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return $this->resource->getConnection();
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
