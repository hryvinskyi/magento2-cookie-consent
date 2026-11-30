<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Fixture;

use Hryvinskyi\CookieConsent\Model\ResourceModel\Revision;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * Reads the revision table as it is stored, and removes what a test that commits added to it
 */
class RevisionHistoryRows
{
    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * Every row, lowest revision first
     *
     * @return list<array{revision: int, cause: string, detail: string}>
     */
    public function all(): array
    {
        return $this->above(null);
    }

    /**
     * The rows above a revision, lowest first
     *
     * @param int|null $revision null for every row
     * @return list<array{revision: int, cause: string, detail: string}>
     */
    public function above(?int $revision): array
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from($this->table(), [Revision::REVISION, Revision::CAUSE, Revision::DETAIL])
            ->order(Revision::REVISION);
        if ($revision !== null) {
            $select->where(Revision::REVISION . ' > ?', $revision);
        }

        $rows = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rows[] = [
                'revision' => is_numeric($row[Revision::REVISION] ?? null) ? (int) $row[Revision::REVISION] : 0,
                'cause' => is_string($row[Revision::CAUSE] ?? null) ? $row[Revision::CAUSE] : '',
                'detail' => is_string($row[Revision::DETAIL] ?? null) ? $row[Revision::DETAIL] : '',
            ];
        }

        return $rows;
    }

    /**
     * The highest row
     *
     * @return array{revision: int, cause: string, detail: string}|null null when the table is empty
     */
    public function last(): ?array
    {
        $rows = $this->all();

        return $rows === [] ? null : $rows[count($rows) - 1];
    }

    /**
     * The highest stored revision
     *
     * @return int|null null when the table is empty
     */
    public function highest(): ?int
    {
        return $this->last()['revision'] ?? null;
    }

    /**
     * Delete the rows above a revision
     *
     * @param int|null $revision null deletes every row
     * @return void
     */
    public function deleteAbove(?int $revision): void
    {
        $this->connection()->delete(
            $this->table(),
            $revision === null ? [] : [Revision::REVISION . ' > ?' => $revision]
        );
    }

    /**
     * Delete every row
     *
     * @return void
     */
    public function deleteAll(): void
    {
        $this->deleteAbove(null);
    }

    /**
     * The connection the module's tables live on
     *
     * @return AdapterInterface
     */
    public function connection(): AdapterInterface
    {
        return $this->resource->getConnection();
    }

    /**
     * The revision table's name, with the installation's prefix
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resource->getTableName(Revision::TABLE);
    }
}
