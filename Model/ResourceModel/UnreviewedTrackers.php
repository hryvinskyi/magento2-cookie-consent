<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Model\Attention\UnreviewedTrackerCountInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\Tracker as TrackerModel;
use Magento\Framework\App\ResourceConnection;

/**
 * Counts the tracker rows whose review flag is down, on the default connection
 */
class UnreviewedTrackers implements UnreviewedTrackerCountInterface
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
    public function count(): int
    {
        $connection = $this->resource->getConnection();
        $count = $connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName(Tracker::TABLE), ['count' => 'COUNT(*)'])
                ->where(TrackerModel::IS_REVIEWED . ' = ?', 0)
        );

        return is_numeric($count) ? (int) $count : 0;
    }
}
