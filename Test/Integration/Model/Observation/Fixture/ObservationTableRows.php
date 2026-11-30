<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Observation;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * Reads and writes the observation table directly, bypassing the module's own code
 *
 * Every row a test stores carries a name that starts with the test prefix, so a test that cannot roll back removes
 * exactly what it stored.
 */
class ObservationTableRows
{
    public const PREFIX = '_cc_obs_test_';

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * Store a row as an earlier request would have; the columns not given take the table's defaults
     *
     * @param StorageKind $kind
     * @param string $name
     * @param array<string, int|string|null> $columns
     * @return int the row's id
     */
    public function insert(StorageKind $kind, string $name, array $columns = []): int
    {
        $today = gmdate('Y-m-d');
        $this->connection()->insert(
            $this->table(),
            $columns + [
                Observation::STORAGE_KIND => $kind->value,
                Observation::NAME => $name,
                Observation::EVIDENCE => 'browser',
                Observation::FIRST_SEEN_ON => $today,
                Observation::LAST_SEEN_ON => $today,
            ]
        );

        $id = $this->row($kind, $name)[Observation::ID] ?? null;

        return is_numeric($id) ? (int) $id : 0;
    }

    /**
     * Store many waiting browser rows at once, in this order, each seen on one day: the given one
     *
     * @param list<string> $names
     * @param string $day YYYY-MM-DD
     * @return void
     */
    public function insertWaiting(array $names, string $day): void
    {
        if ($names === []) {
            return;
        }
        $this->connection()->insertMultiple(
            $this->table(),
            array_map(
                static fn (string $name): array => [
                    Observation::STORAGE_KIND => StorageKind::Cookie->value,
                    Observation::NAME => $name,
                    Observation::EVIDENCE => 'browser',
                    Observation::FIRST_SEEN_ON => $day,
                    Observation::LAST_SEEN_ON => $day,
                ],
                $names
            )
        );
    }

    /**
     * The stored row of the kind and name, as the database returns it
     *
     * @param StorageKind $kind
     * @param string $name
     * @return array<mixed>|null
     */
    public function row(StorageKind $kind, string $name): ?array
    {
        $connection = $this->connection();
        $row = $connection->fetchRow(
            $connection->select()
                ->from($this->table())
                ->where(Observation::STORAGE_KIND . ' = ?', $kind->value)
                ->where(Observation::NAME . ' = ?', $name)
        );

        return is_array($row) ? $row : null;
    }

    /**
     * How many waiting rows the table holds, of every storage kind and name
     *
     * @return int
     */
    public function waiting(): int
    {
        $connection = $this->connection();
        $count = $connection->fetchOne(
            $connection->select()->from($this->table(), ['rows' => 'COUNT(*)'])->where('status = ?', 'waiting')
        );

        return is_numeric($count) ? (int) $count : 0;
    }

    /**
     * How many rows carry a name that starts with the prefix
     *
     * @param string $prefix
     * @return int
     */
    public function named(string $prefix = self::PREFIX): int
    {
        $connection = $this->connection();
        $count = $connection->fetchOne(
            $connection->select()
                ->from($this->table(), ['rows' => 'COUNT(*)'])
                ->where('LEFT(' . Observation::NAME . ', ' . strlen($prefix) . ') = ?', $prefix)
        );

        return is_numeric($count) ? (int) $count : 0;
    }

    /**
     * Delete every row whose name starts with the test prefix
     *
     * @return void
     */
    public function removeTestRows(): void
    {
        $this->connection()->delete(
            $this->table(),
            ['LEFT(' . Observation::NAME . ', ' . strlen(self::PREFIX) . ') = ?' => self::PREFIX]
        );
    }

    /**
     * The connection the table lives on
     *
     * @return AdapterInterface
     */
    public function connection(): AdapterInterface
    {
        return $this->resource->getConnection();
    }

    /**
     * @return string
     */
    private function table(): string
    {
        return $this->resource->getTableName(Observation::TABLE);
    }
}
