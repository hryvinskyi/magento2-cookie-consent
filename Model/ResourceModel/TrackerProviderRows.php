<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\StoreProviderBackfillRowsInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\Tracker as TrackerModel;
use Magento\Framework\App\ResourceConnection;

/**
 * Renames a provider in the tracker and suggestion tables, one update each; only the catalogue advisor's suggestions
 */
class TrackerProviderRows implements StoreProviderBackfillRowsInterface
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
    public function rename(array $names, string $provider): int
    {
        if ($names === []) {
            return 0;
        }
        $connection = $this->resource->getConnection();
        $renamed = $connection->update(
            $this->resource->getTableName(Tracker::TABLE),
            [TrackerModel::PROVIDER => $provider],
            [TrackerModel::PROVIDER . ' IN (?)' => $names, TrackerModel::PROVIDER_URL . ' = ?' => '']
        );
        $connection->update(
            $this->resource->getTableName(Suggestion::TABLE),
            [Suggestion::PROVIDER => $provider],
            [
                Suggestion::ADVISOR . ' = ?' => TrackerInterface::ORIGIN_CATALOG,
                Suggestion::PROVIDER . ' IN (?)' => $names,
                'COALESCE(' . Suggestion::PROVIDER_URL . ", '') = ?" => '',
            ]
        );

        return $renamed;
    }
}
