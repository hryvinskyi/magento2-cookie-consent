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
 * The run's page of due observations, read from the observation and suggestion tables in one query
 *
 * The waiting rows are found through the observation table's index on its status; for each, whether an advisor is
 * not due is a lookup by the suggestion table's primary key (observation, advisor). An advisor is not due when its
 * row holds a suggestion, was asked today, or — with a limit — has used up its attempts: the rule DueRule states,
 * written as SQL. An observation is picked when, for some advisor, no such row exists.
 */
class DueObservations implements DueObservationsInterface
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
    public function page(array $maxAttempts, string $today, array $excluded, int $limit): array
    {
        if ($maxAttempts === [] || $limit <= 0) {
            return [];
        }

        $connection = $this->resource->getConnection();
        $id = 'observation.' . ObservationResource::ID;
        $select = $connection->select()
            ->from(
                ['observation' => $this->resource->getTableName(ObservationResource::TABLE)],
                [ObservationResource::ID]
            )
            ->where('observation.' . ObservationResource::STATUS . ' = ?', ObservationStatus::Waiting->value)
            ->where(implode(' OR ', array_map(
                fn (string $advisor, int $max): string => $this->isDue($advisor, $max, $today, $id),
                array_keys($maxAttempts),
                $maxAttempts
            )))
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
            ->limit(min($limit, self::MAX_PAGE));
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

    /**
     * The condition that the advisor is due for the observation row
     *
     * @param string $advisor
     * @param int $maxAttempts 0 for no limit
     * @param string $today
     * @param string $observationId the qualified id column of the observation row
     * @return string
     */
    private function isDue(string $advisor, int $maxAttempts, string $today, string $observationId): string
    {
        $connection = $this->resource->getConnection();
        $notDue = [
            'suggestion.' . SuggestionResource::HAS_SUGGESTION . ' = 1',
            $connection->quoteInto('suggestion.' . SuggestionResource::LAST_ASKED_ON . ' >= ?', $today),
        ];
        if ($maxAttempts > 0) {
            $notDue[] = $connection->quoteInto('suggestion.' . SuggestionResource::ATTEMPTS . ' >= ?', $maxAttempts);
        }

        $answered = $connection->select()
            ->from(
                ['suggestion' => $this->resource->getTableName(SuggestionResource::TABLE)],
                [SuggestionResource::OBSERVATION_ID]
            )
            ->where('suggestion.' . SuggestionResource::OBSERVATION_ID . ' = ' . $observationId)
            ->where($connection->quoteInto('suggestion.' . SuggestionResource::ADVISOR . ' = ?', $advisor))
            ->where(implode(' OR ', $notDue));

        return 'NOT EXISTS (' . $answered->assemble() . ')';
    }
}
