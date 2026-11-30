<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Tracker\Fixture;

use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * Reads the tracker tables as they are stored, bypassing the module's own code
 */
class TrackerTableRows
{
    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * How many tracker rows the table holds
     *
     * @return int
     */
    public function trackers(): int
    {
        return $this->count(Tracker::TABLE, null);
    }

    /**
     * How many text rows the text table holds, for one tracker or for all
     *
     * @param int|null $trackerId
     * @return int
     */
    public function texts(?int $trackerId = null): int
    {
        return $this->count(Tracker::TEXT_TABLE, $trackerId);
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
     * @param string $table
     * @param int|null $trackerId
     * @return int
     */
    private function count(string $table, ?int $trackerId): int
    {
        $connection = $this->connection();
        $select = $connection->select()->from($this->resource->getTableName($table), ['rows' => 'COUNT(*)']);
        if ($trackerId !== null) {
            $select->where('tracker_id = ?', $trackerId);
        }
        $count = $connection->fetchOne($select);

        return is_numeric($count) ? (int) $count : 0;
    }
}
