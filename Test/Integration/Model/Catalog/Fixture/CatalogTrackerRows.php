<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Catalog\Fixture;

use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker;
use Magento\Framework\App\ResourceConnection;

/**
 * Reads the tracker tables as they are stored, bypassing the module's own code
 */
class CatalogTrackerRows
{
    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * The stored row of the tracker of this storage kind and pattern, every column as the database returns it
     *
     * @param string $kind
     * @param string $pattern
     * @return array<string, mixed>|null
     */
    public function row(string $kind, string $pattern): ?array
    {
        $connection = $this->resource->getConnection();
        $row = $connection->fetchRow(
            $connection->select()
                ->from($this->resource->getTableName(Tracker::TABLE))
                ->where('storage_kind = ?', $kind)
                ->where('BINARY pattern = ?', $pattern)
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
     * Every tracker row, every column, by id
     *
     * @return list<array<mixed>>
     */
    public function all(): array
    {
        $connection = $this->resource->getConnection();
        $rows = $connection->fetchAll(
            $connection->select()->from($this->resource->getTableName(Tracker::TABLE))->order('tracker_id')
        );

        return array_values(array_filter($rows, 'is_array'));
    }

    /**
     * How many text rows the tracker with this id has
     *
     * @param int $trackerId
     * @return int
     */
    public function texts(int $trackerId): int
    {
        $connection = $this->resource->getConnection();

        return (int) $connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName(Tracker::TEXT_TABLE), ['COUNT(*)'])
                ->where('tracker_id = ?', $trackerId)
        );
    }
}
