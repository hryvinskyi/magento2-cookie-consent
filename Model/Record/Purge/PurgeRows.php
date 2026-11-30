<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Purge;

use Hryvinskyi\CookieConsent\Model\ResourceModel\Record;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Snapshot;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * The purge's deletes over the record and snapshot tables, on the default connection
 *
 * Each batch selects the primary keys first, in key order, and then deletes those keys while repeating the
 * condition in the delete itself: a row that stopped qualifying between the two statements — a snapshot a record
 * started to name meanwhile — stays. The times compare on the connection's UTC session, as the record table
 * writes them.
 */
class PurgeRows implements PurgeRowsInterface
{
    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @inheritDoc
     */
    public function deleteRecordsBefore(int $before, int $limit): int
    {
        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName(Record::TABLE);
        $condition = Record::RECORDED_AT . ' < FROM_UNIXTIME(?)';
        $ids = $connection->fetchCol(
            $connection->select()
                ->from($table, [Record::RECORD_ID])
                ->where($condition, $before)
                ->order(Record::RECORD_ID)
                ->limit($limit)
        );
        if ($ids === []) {
            return 0;
        }

        return $connection->delete(
            $table,
            [
                Record::RECORD_ID . ' IN (?)' => $ids,
                $condition => $before,
            ]
        );
    }

    /**
     * @inheritDoc
     */
    public function deleteOrphanSnapshotsBefore(int $before, int $limit): int
    {
        $connection = $this->resource->getConnection();
        $snapshots = $this->resource->getTableName(Snapshot::TABLE);
        $ids = $connection->fetchCol(
            $connection->select()
                ->from(['snapshot' => $snapshots], [Snapshot::SNAPSHOT_ID])
                ->where('snapshot.' . Snapshot::CREATED_AT . ' < FROM_UNIXTIME(?)', $before)
                ->where($this->notNewest($connection, $snapshots))
                ->where($this->namedByNoRecord($connection, 'snapshot'))
                ->order('snapshot.' . Snapshot::SNAPSHOT_ID)
                ->limit($limit)
        );
        if ($ids === []) {
            return 0;
        }

        return $connection->delete(
            $snapshots,
            [
                Snapshot::SNAPSHOT_ID . ' IN (?)' => $ids,
                $this->namedByNoRecord($connection, $connection->quoteIdentifier($snapshots)),
            ]
        );
    }

    /**
     * The condition that a snapshot (aliased `snapshot`) is not the newest of its store
     *
     * Snapshot ids grow with every insert, so the newest of a store is its highest id.
     *
     * @param AdapterInterface $connection
     * @param string $snapshots the snapshot table's name
     * @return string
     */
    private function notNewest(AdapterInterface $connection, string $snapshots): string
    {
        return sprintf(
            'snapshot.%1$s < (SELECT MAX(newest.%1$s) FROM %2$s AS newest WHERE newest.%3$s = snapshot.%3$s)',
            Snapshot::SNAPSHOT_ID,
            $connection->quoteIdentifier($snapshots),
            Snapshot::STORE_ID
        );
    }

    /**
     * The condition that no record of the snapshot's store names its hash
     *
     * @param AdapterInterface $connection
     * @param string $snapshot how the statement names the snapshot table, quoted or an alias
     * @return string
     */
    private function namedByNoRecord(AdapterInterface $connection, string $snapshot): string
    {
        return sprintf(
            'NOT EXISTS (SELECT 1 FROM %s AS record WHERE record.%s = %s.%s AND record.%s = %s.%s)',
            $connection->quoteIdentifier($this->resource->getTableName(Record::TABLE)),
            Record::STORE_ID,
            $snapshot,
            Snapshot::STORE_ID,
            Record::POLICY_HASH,
            $snapshot,
            Snapshot::HASH
        );
    }
}
