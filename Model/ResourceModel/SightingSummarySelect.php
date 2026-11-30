<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

/**
 * The parts of a query that read the day counts of observed names: a summary per observation since a day, and the
 * condition that an observation was seen without consent since a day
 *
 * The rank of a state is the state's own severity, written into the query as a map of values, so the order the
 * database sorts by is the order the states declare. A summary's rank is its worst state's, with allowed and unknown
 * ranked alike: only the states that flag a name come first.
 */
class SightingSummarySelect
{
    public const SIGHTINGS = 'sightings';
    public const RANK = 'flag_rank';
    public const STATES = 'states';
    public const STORE_IDS = 'store_ids';

    /** What separates the values of a listed column */
    public const SEPARATOR = ',';

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * One row per observation counted since the day: its id, its sightings, its rank, its states and store views
     *
     * The states and the store views are each listed once, joined by the separator; an unknown state is listed as
     * the empty value.
     *
     * @param string $day YYYY-MM-DD, the first day counted
     * @return Select
     */
    public function since(string $day): Select
    {
        $connection = $this->resource->getConnection();
        $counted = 'counted.';

        return $connection->select()
            ->from(
                ['counted' => $this->resource->getTableName(SightingLedger::DAY_TABLE)],
                [
                    SightingLedger::OBSERVATION_ID => $counted . SightingLedger::OBSERVATION_ID,
                    self::SIGHTINGS => 'SUM(' . $counted . SightingLedger::SIGHTINGS . ')',
                    self::RANK => 'LEAST(MIN(' . $this->severity($counted . SightingLedger::STATE) . '), '
                        . $this->unflaggedRank() . ')',
                    self::STATES => 'GROUP_CONCAT(DISTINCT ' . $counted . SightingLedger::STATE
                        . " SEPARATOR '" . self::SEPARATOR . "')",
                    self::STORE_IDS => 'GROUP_CONCAT(DISTINCT ' . $counted . SightingLedger::STORE_ID
                        . " SEPARATOR '" . self::SEPARATOR . "')",
                ]
            )
            ->where($counted . SightingLedger::DAY . ' >= ?', $day)
            ->group($counted . SightingLedger::OBSERVATION_ID);
    }

    /**
     * The condition that the observation an id expression names was seen without consent since the day
     *
     * @param string $observationId the column or expression holding the observation id
     * @param string $day YYYY-MM-DD
     * @return string
     */
    public function flaggedSince(string $observationId, string $day): string
    {
        $connection = $this->resource->getConnection();
        $flagged = 'flagged.';
        $select = $connection->select()
            ->from(
                ['flagged' => $this->resource->getTableName(SightingLedger::DAY_TABLE)],
                [SightingLedger::OBSERVATION_ID]
            )
            ->where($flagged . SightingLedger::OBSERVATION_ID . ' = ' . $observationId)
            ->where($flagged . SightingLedger::DAY . ' >= ?', $day)
            ->where($flagged . SightingLedger::STATE . ' IN (?)', $this->flaggedValues())
            ->limit(1);

        return 'EXISTS (' . $select->assemble() . ')';
    }

    /**
     * The rank of a row without a flag: allowed, unknown, or not counted at all
     *
     * @return int
     */
    public function unflaggedRank(): int
    {
        return ObservationState::Allowed->severity();
    }

    /**
     * The values of the states that flag a name
     *
     * @return list<string>
     */
    public function flaggedValues(): array
    {
        $values = [];
        foreach (ObservationState::cases() as $state) {
            if ($state->isFlag()) {
                $values[] = $state->value;
            }
        }

        return $values;
    }

    /**
     * The severity of the state a column holds, as the states declare it; a value no state has ranks unflagged
     *
     * @param string $column
     * @return string
     */
    private function severity(string $column): string
    {
        $connection = $this->resource->getConnection();
        $cases = '';
        foreach (ObservationState::cases() as $state) {
            $cases .= $connection->quoteInto(' WHEN ?', $state->value) . ' THEN ' . $state->severity();
        }

        return 'CASE ' . $column . $cases . ' ELSE ' . $this->unflaggedRank() . ' END';
    }
}
