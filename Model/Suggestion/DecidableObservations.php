<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Observation as ObservationResource;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Suggestion as SuggestionResource;
use Magento\Framework\App\ResourceConnection;

/**
 * The run's page of observations to decide on again, read from the observation and suggestion tables in one query
 *
 * The waiting rows are found through the observation table's index on its status; whether one holds a suggestion
 * is a lookup by the suggestion table's primary key, which starts with the observation.
 */
class DecidableObservations implements DecidableObservationsInterface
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
    public function page(int $minDays, array $excluded, int $limit): array
    {
        if ($limit <= 0) {
            return [];
        }

        $connection = $this->resource->getConnection();
        $id = 'observation.' . ObservationResource::ID;
        $proposed = $connection->select()
            ->from(
                ['suggestion' => $this->resource->getTableName(SuggestionResource::TABLE)],
                [SuggestionResource::OBSERVATION_ID]
            )
            ->where('suggestion.' . SuggestionResource::OBSERVATION_ID . ' = ' . $id)
            ->where('suggestion.' . SuggestionResource::HAS_SUGGESTION . ' = ?', 1);

        $select = $connection->select()
            ->from(
                ['observation' => $this->resource->getTableName(ObservationResource::TABLE)],
                [ObservationResource::ID]
            )
            ->where('observation.' . ObservationResource::STATUS . ' = ?', ObservationStatus::Waiting->value)
            ->where('observation.' . ObservationResource::IS_AUTO_BARRED . ' = ?', 0)
            ->where('observation.' . ObservationResource::DAYS_SEEN . ' >= ?', max(1, $minDays))
            ->where('EXISTS (' . $proposed->assemble() . ')')
            ->order([
                $connection->getCheckSql(
                    $connection->quoteInto(
                        'observation.' . ObservationResource::EVIDENCE . ' = ?',
                        Evidence::Server->value
                    ),
                    '0',
                    '1'
                ),
                'observation.' . ObservationResource::DAYS_SEEN . ' DESC',
                $id . ' ASC',
            ])
            ->limit(min($limit, DueObservationsInterface::MAX_PAGE));
        if ($excluded !== []) {
            $select->where($id . ' NOT IN (?)', $excluded);
        }

        $ids = [];
        foreach ($connection->fetchCol($select) as $value) {
            if (is_numeric($value)) {
                $ids[] = (int) $value;
            }
        }

        return $ids;
    }
}
