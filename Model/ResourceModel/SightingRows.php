<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Model\Observation\SightingRowsInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Observation as ObservationResource;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * Reads the sighting counters for the inbox's readers, one query a method
 *
 * The observed name is binary and read as the bytes stored; a path is read as stored.
 *
 * @phpstan-import-type PageRow from SightingRowsInterface
 * @phpstan-import-type FlaggedRow from SightingRowsInterface
 */
class SightingRows implements SightingRowsInterface
{
    private const UNREADABLE = 'The cookie consent sighting column "%s" does not hold a value of its type.';

    /**
     * @param ResourceConnection $resource
     * @param SightingSummarySelect $summaries
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly SightingSummarySelect $summaries
    ) {
    }

    /**
     * @inheritDoc
     */
    public function pages(array $observationIds, int $perObservation): array
    {
        if ($observationIds === [] || $perObservation < 1) {
            return [];
        }
        $connection = $this->connection();
        $select = $connection->select()
            ->from(
                $this->resource->getTableName(SightingLedger::PAGE_TABLE),
                [
                    SightingLedger::OBSERVATION_ID,
                    SightingLedger::PATH,
                    SightingLedger::SIGHTINGS,
                    SightingLedger::LAST_SEEN_ON,
                ]
            )
            ->where(SightingLedger::OBSERVATION_ID . ' IN (?)', $observationIds)
            ->order([
                SightingLedger::OBSERVATION_ID . ' ASC',
                SightingLedger::SIGHTINGS . ' DESC',
                SightingLedger::LAST_SEEN_ON . ' DESC',
                SightingLedger::PATH . ' ASC',
            ]);

        $pages = [];
        foreach ($connection->fetchAll($select) as $row) {
            $id = $this->number($row, SightingLedger::OBSERVATION_ID);
            if (count($pages[$id] ?? []) >= $perObservation) {
                continue;
            }
            $pages[$id][] = [
                'path' => $this->text($row, SightingLedger::PATH),
                'sightings' => $this->number($row, SightingLedger::SIGHTINGS),
                'last_seen_on' => $this->text($row, SightingLedger::LAST_SEEN_ON),
            ];
        }

        return $pages;
    }

    /**
     * @inheritDoc
     */
    public function reports(string $from, string $to): int
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from(
                $this->resource->getTableName(SightingLedger::REPORT_TABLE),
                ['reports' => 'COALESCE(SUM(' . SightingLedger::REPORTS . '), 0)']
            )
            ->where(SightingLedger::DAY . ' >= ?', $from)
            ->where(SightingLedger::DAY . ' <= ?', $to);
        $reports = $connection->fetchOne($select);

        return is_numeric($reports) ? (int) $reports : 0;
    }

    /**
     * @inheritDoc
     */
    public function flaggedWaiting(string $since): array
    {
        $connection = $this->connection();
        $observation = 'observation.';
        $counted = 'counted.';
        $flagged = $connection->quoteInto(
            $counted . SightingLedger::STATE . ' IN (?)',
            $this->summaries->flaggedValues()
        );
        $select = $connection->select()
            ->from(
                ['observation' => $this->resource->getTableName(ObservationResource::TABLE)],
                [
                    ObservationResource::NAME => $observation . ObservationResource::NAME,
                    ObservationResource::INITIATOR => $observation . ObservationResource::INITIATOR,
                ]
            )
            ->join(
                ['counted' => $this->resource->getTableName(SightingLedger::DAY_TABLE)],
                $counted . SightingLedger::OBSERVATION_ID . ' = ' . $observation . ObservationResource::ID,
                [
                    SightingSummarySelect::SIGHTINGS => 'SUM(' . $counted . SightingLedger::SIGHTINGS . ')',
                    SightingSummarySelect::STATES => 'GROUP_CONCAT(DISTINCT ' . $counted . SightingLedger::STATE
                        . " SEPARATOR '" . SightingSummarySelect::SEPARATOR . "')",
                ]
            )
            ->where($observation . ObservationResource::STATUS . ' = ?', ObservationStatus::Waiting->value)
            ->where($counted . SightingLedger::DAY . ' >= ?', $since)
            ->group([
                $observation . ObservationResource::ID,
                $observation . ObservationResource::NAME,
                $observation . ObservationResource::INITIATOR,
            ]);
        $select->having('MAX(' . $flagged . ') = 1');

        $rows = [];
        foreach ($connection->fetchAll($select) as $row) {
            $rows[] = [
                'name' => $this->text($row, ObservationResource::NAME),
                'initiator' => $this->text($row, ObservationResource::INITIATOR),
                'sightings' => $this->number($row, SightingSummarySelect::SIGHTINGS),
                'states' => explode(
                    SightingSummarySelect::SEPARATOR,
                    $this->text($row, SightingSummarySelect::STATES)
                ),
            ];
        }

        return $rows;
    }

    /**
     * A text column
     *
     * @param mixed $row a row as the connection returned it
     * @param string $column
     * @return string
     */
    private function text(mixed $row, string $column): string
    {
        $value = is_array($row) ? $row[$column] ?? null : null;
        if (!is_string($value)) {
            throw new \UnexpectedValueException(sprintf(self::UNREADABLE, $column));
        }

        return $value;
    }

    /**
     * A whole-number column
     *
     * @param mixed $row a row as the connection returned it
     * @param string $column
     * @return int
     */
    private function number(mixed $row, string $column): int
    {
        $value = is_array($row) ? $row[$column] ?? null : null;
        if (is_int($value)) {
            return $value;
        }
        if (!is_string($value) || !ctype_digit($value)) {
            throw new \UnexpectedValueException(sprintf(self::UNREADABLE, $column));
        }

        return (int) $value;
    }

    /**
     * The default connection
     *
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return $this->resource->getConnection();
    }
}
