<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Model\Suggestion\ReviewedProviderRowsInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\Tracker as TrackerModel;
use Magento\Framework\App\ResourceConnection;

/**
 * Reads the distinct provider names of the reviewed trackers from the tracker table, in one query
 */
class SuggestionReviewedProviders implements ReviewedProviderRowsInterface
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
    public function reviewedProviders(): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->distinct()
            ->from($this->resource->getTableName(Tracker::TABLE), [TrackerModel::PROVIDER])
            ->where(TrackerModel::IS_REVIEWED . ' = ?', 1)
            ->where(TrackerModel::PROVIDER . ' <> ?', '');

        $providers = [];
        foreach ($connection->fetchCol($select) as $provider) {
            if (is_string($provider) && $provider !== '') {
                $providers[] = $provider;
            }
        }

        return $providers;
    }
}
