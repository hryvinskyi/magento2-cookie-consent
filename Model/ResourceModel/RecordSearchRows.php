<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;
use Hryvinskyi\CookieConsent\Model\Record\Search\RecordSearchRowsInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;

/**
 * Searches the record table on the default connection, by keyset on the primary key
 *
 * Ids rise with the server's time, so the newest record has the highest id and a page is the ids below the cursor
 * in descending order. A count reads a sub-select limited to the count's own limit, so it never scans further; it
 * walks in the page's order, so with no filter but the test flag it still reads through the primary key. The period
 * compares the server's time on the connection's UTC session, as the record table writes it: from is inclusive, to
 * exclusive.
 */
class RecordSearchRows implements RecordSearchRowsInterface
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
    public function ids(RecordQueryInterface $query, int $limit): array
    {
        $connection = $this->resource->getConnection();
        $select = $this->matching($connection, $query, [Record::RECORD_ID])
            ->order(Record::RECORD_ID . ' ' . Select::SQL_DESC)
            ->limit($limit);
        $before = $query->getBefore();
        if ($before !== null) {
            $select->where(Record::RECORD_ID . ' < ?', $before);
        }

        $ids = [];
        foreach ($connection->fetchCol($select) as $id) {
            if (!is_numeric($id)) {
                throw new \UnexpectedValueException('A consent record id is not a number.');
            }
            $ids[] = (int) $id;
        }

        return $ids;
    }

    /**
     * @inheritDoc
     */
    public function count(RecordQueryInterface $query, int $limit): int
    {
        $connection = $this->resource->getConnection();
        $matched = $this->matching($connection, $query, [Record::RECORD_ID])
            ->order(Record::RECORD_ID . ' ' . Select::SQL_DESC)
            ->limit($limit);
        $count = $connection->fetchOne(
            $connection->select()->from(['matched' => $matched], ['matching' => 'COUNT(*)'])
        );
        if (!is_numeric($count)) {
            throw new \UnexpectedValueException('A consent record count is not a number.');
        }

        return (int) $count;
    }

    /**
     * The rows the query's filters match, with the columns given
     *
     * @param AdapterInterface $connection
     * @param RecordQueryInterface $query
     * @param list<string> $columns
     * @return Select
     */
    private function matching(AdapterInterface $connection, RecordQueryInterface $query, array $columns): Select
    {
        $select = $connection->select()->from($this->resource->getTableName(Record::TABLE), $columns);
        if (!$query->includesTest()) {
            $select->where(Record::IS_TEST . ' = ?', 0);
        }
        $from = $query->getFrom();
        if ($from !== null) {
            $select->where(Record::RECORDED_AT . ' >= FROM_UNIXTIME(?)', $from);
        }
        $to = $query->getTo();
        if ($to !== null) {
            $select->where(Record::RECORDED_AT . ' < FROM_UNIXTIME(?)', $to);
        }
        $storeId = $query->getStoreId();
        if ($storeId !== null) {
            $select->where(Record::STORE_ID . ' = ?', $storeId);
        }
        $method = $query->getMethod();
        if ($method !== null) {
            $select->where(Record::METHOD . ' = ?', $method->value);
        }

        return $select;
    }
}
