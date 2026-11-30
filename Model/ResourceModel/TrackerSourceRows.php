<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\SourceBackfillRowsInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\Tracker as TrackerModel;
use Magento\Framework\App\ResourceConnection;

/**
 * The tracker rows the source backfill reads and writes, in two queries and one update per source
 */
class TrackerSourceRows implements SourceBackfillRowsInterface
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
    public function toFill(): array
    {
        $connection = $this->resource->getConnection();
        $observed = [];
        foreach ($connection->fetchCol(
            $connection->select()
                ->distinct()
                ->from($this->resource->getTableName(Observation::TABLE), [Observation::TRACKER_ID])
                ->where(Observation::TRACKER_ID . ' IS NOT NULL')
        ) as $trackerId) {
            if (is_numeric($trackerId)) {
                $observed[(int) $trackerId] = true;
            }
        }

        $rows = [];
        $select = $connection->select()
            ->from($this->resource->getTableName(Tracker::TABLE), [TrackerModel::ID, TrackerModel::ORIGIN])
            ->where(TrackerModel::SOURCE . ' = ?', TrackerInterface::SOURCE_HAND)
            ->order(TrackerModel::ID);
        foreach ($connection->fetchAll($select) as $row) {
            if (!is_array($row) || !is_numeric($row[TrackerModel::ID] ?? null)) {
                continue;
            }
            $trackerId = (int) $row[TrackerModel::ID];
            $origin = $row[TrackerModel::ORIGIN] ?? null;
            $rows[] = [
                'tracker_id' => $trackerId,
                'origin' => is_string($origin) ? $origin : '',
                'observed' => isset($observed[$trackerId]),
            ];
        }

        return $rows;
    }

    /**
     * @inheritDoc
     */
    public function fill(string $source, array $trackerIds): void
    {
        if ($trackerIds === []) {
            return;
        }
        $this->resource->getConnection()->update(
            $this->resource->getTableName(Tracker::TABLE),
            [TrackerModel::SOURCE => $source],
            [TrackerModel::ID . ' IN (?)' => $trackerIds]
        );
    }
}
