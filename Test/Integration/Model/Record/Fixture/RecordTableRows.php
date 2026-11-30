<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture;

use Hryvinskyi\CookieConsent\Model\ResourceModel\Record;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * Reads and clears the record table as it is stored, bypassing the module's own code
 */
class RecordTableRows
{
    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * How many rows hold a consent id
     *
     * @param string $consentId
     * @return int
     */
    public function count(string $consentId): int
    {
        $connection = $this->connection();
        $count = $connection->fetchOne(
            $connection->select()
                ->from($this->table(), ['rows' => 'COUNT(*)'])
                ->where(Record::CONSENT_ID . ' = ?', $consentId)
        );

        return is_numeric($count) ? (int) $count : 0;
    }

    /**
     * The stored row of a consent id, every column as the database returns it; null when there is none
     *
     * @param string $consentId
     * @return array<string, mixed>|null
     */
    public function row(string $consentId): ?array
    {
        $connection = $this->connection();
        $row = $connection->fetchRow(
            $connection->select()
                ->from($this->table())
                ->where(Record::CONSENT_ID . ' = ?', $consentId)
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
     * Delete the rows of these consent ids, committed at once
     *
     * @param list<string> $consentIds
     * @return void
     */
    public function delete(array $consentIds): void
    {
        if ($consentIds !== []) {
            $this->connection()->delete($this->table(), [Record::CONSENT_ID . ' IN (?)' => $consentIds]);
        }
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
     * The record table's name, with the installation's prefix
     *
     * @return string
     */
    public function table(): string
    {
        return $this->resource->getTableName(Record::TABLE);
    }
}
