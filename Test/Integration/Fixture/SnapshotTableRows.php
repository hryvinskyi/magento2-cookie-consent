<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Fixture;

use Hryvinskyi\CookieConsent\Model\ResourceModel\Snapshot;
use Magento\Framework\App\ResourceConnection;

/**
 * Reads the snapshot table as it is stored, bypassing the module's own code
 */
class SnapshotTableRows
{
    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * How many rows the table holds, for one store or for all
     *
     * @param int|null $storeId
     * @return int
     */
    public function count(?int $storeId = null): int
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()->from($this->table(), ['rows' => 'COUNT(*)']);
        if ($storeId !== null) {
            $select->where(Snapshot::STORE_ID . ' = ?', $storeId);
        }
        $count = $connection->fetchOne($select);

        return is_numeric($count) ? (int) $count : 0;
    }

    /**
     * The hashes stored for a store, in the order they were stored
     *
     * @param int $storeId
     * @return list<string>
     */
    public function hashes(int $storeId): array
    {
        $connection = $this->resource->getConnection();
        $hashes = [];
        foreach ($connection->fetchCol(
            $connection->select()
                ->from($this->table(), [Snapshot::HASH])
                ->where(Snapshot::STORE_ID . ' = ?', $storeId)
                ->order(Snapshot::SNAPSHOT_ID)
        ) as $hash) {
            $hashes[] = is_string($hash) ? $hash : '';
        }

        return $hashes;
    }

    /**
     * The stored row of a store and hash, every column as the database returns it; null when there is none
     *
     * @param int $storeId
     * @param string $hash
     * @return array<string, mixed>|null
     */
    public function row(int $storeId, string $hash): ?array
    {
        $connection = $this->resource->getConnection();
        $row = $connection->fetchRow(
            $connection->select()
                ->from($this->table())
                ->where(Snapshot::STORE_ID . ' = ?', $storeId)
                ->where(Snapshot::HASH . ' = ?', $hash)
        );
        if (!is_array($row)) {
            return null;
        }
        $typed = [];
        foreach ($row as $column => $value) {
            $typed[(string) $column] = $value;
        }

        return $typed;
    }

    /**
     * The snapshot table's name, with the installation's prefix
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resource->getTableName(Snapshot::TABLE);
    }
}
