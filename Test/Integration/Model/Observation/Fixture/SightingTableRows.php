<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture;

use Hryvinskyi\CookieConsent\Model\ResourceModel\Observation;
use Hryvinskyi\CookieConsent\Model\ResourceModel\SightingLedger;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * Reads and seeds the sighting counters for a test, as the database holds them
 *
 * A test that cannot roll back puts the session count of a day and store view back with {@see self::putReports()}:
 * the counts of the observations it stored go with them.
 */
class SightingTableRows
{
    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * The day counts of an observation, by `day|store|state`, in that order
     *
     * @param int $observationId
     * @return array<string, int>
     */
    public function days(int $observationId): array
    {
        $connection = $this->connection();
        $rows = $connection->fetchAll(
            $connection->select()
                ->from($this->table(SightingLedger::DAY_TABLE))
                ->where(SightingLedger::OBSERVATION_ID . ' = ?', $observationId)
                ->order([SightingLedger::DAY, SightingLedger::STORE_ID, SightingLedger::STATE])
        );
        $days = [];
        foreach ($rows as $row) {
            $key = $this->text($row, SightingLedger::DAY) . '|' . $this->text($row, SightingLedger::STORE_ID) . '|'
                . $this->text($row, SightingLedger::STATE);
            $days[$key] = (int) $this->text($row, SightingLedger::SIGHTINGS);
        }

        return $days;
    }

    /**
     * The page counts of an observation, by path: its sightings and its last day
     *
     * @param int $observationId
     * @return array<string, array{int, string}>
     */
    public function pages(int $observationId): array
    {
        $connection = $this->connection();
        $rows = $connection->fetchAll(
            $connection->select()
                ->from($this->table(SightingLedger::PAGE_TABLE))
                ->where(SightingLedger::OBSERVATION_ID . ' = ?', $observationId)
                ->order(SightingLedger::PATH)
        );
        $pages = [];
        foreach ($rows as $row) {
            $pages[$this->text($row, SightingLedger::PATH)] = [
                (int) $this->text($row, SightingLedger::SIGHTINGS),
                $this->text($row, SightingLedger::LAST_SEEN_ON),
            ];
        }

        return $pages;
    }

    /**
     * The session count of a day and store view; null when there is none
     *
     * @param string $day
     * @param int $storeId
     * @return int|null
     */
    public function reports(string $day, int $storeId): ?int
    {
        $connection = $this->connection();
        $count = $connection->fetchOne(
            $connection->select()
                ->from($this->table(SightingLedger::REPORT_TABLE), [SightingLedger::REPORTS])
                ->where(SightingLedger::DAY . ' = ?', $day)
                ->where(SightingLedger::STORE_ID . ' = ?', $storeId)
        );

        return is_numeric($count) ? (int) $count : null;
    }

    /**
     * Put the session count of a day and store view back to what it was; none removes it
     *
     * @param string $day
     * @param int $storeId
     * @param int|null $reports
     * @return void
     */
    public function putReports(string $day, int $storeId, ?int $reports): void
    {
        $connection = $this->connection();
        $table = $this->table(SightingLedger::REPORT_TABLE);
        $connection->delete(
            $table,
            [SightingLedger::DAY . ' = ?' => $day, SightingLedger::STORE_ID . ' = ?' => $storeId]
        );
        if ($reports !== null) {
            $connection->insert($table, [
                SightingLedger::DAY => $day,
                SightingLedger::STORE_ID => $storeId,
                SightingLedger::REPORTS => $reports,
            ]);
        }
    }

    /**
     * Store a day count as an earlier report would have
     *
     * @param int $observationId
     * @param string $day
     * @param int $storeId
     * @param string $state
     * @param int $sightings
     * @return void
     */
    public function insertDay(int $observationId, string $day, int $storeId, string $state, int $sightings): void
    {
        $this->connection()->insert($this->table(SightingLedger::DAY_TABLE), [
            SightingLedger::OBSERVATION_ID => $observationId,
            SightingLedger::DAY => $day,
            SightingLedger::STORE_ID => $storeId,
            SightingLedger::STATE => $state,
            SightingLedger::SIGHTINGS => $sightings,
        ]);
    }

    /**
     * Store a page count as an earlier report would have
     *
     * @param int $observationId
     * @param string $path
     * @param int $sightings
     * @param string $lastSeenOn
     * @return void
     */
    public function insertPage(int $observationId, string $path, int $sightings, string $lastSeenOn): void
    {
        $this->connection()->insert($this->table(SightingLedger::PAGE_TABLE), [
            SightingLedger::OBSERVATION_ID => $observationId,
            SightingLedger::PATH => $path,
            SightingLedger::SIGHTINGS => $sightings,
            SightingLedger::LAST_SEEN_ON => $lastSeenOn,
        ]);
    }

    /**
     * Delete an observation the way any writer of the table would
     *
     * @param int $observationId
     * @return void
     */
    public function deleteObservation(int $observationId): void
    {
        $this->connection()->delete(
            $this->table(Observation::TABLE),
            [Observation::ID . ' = ?' => $observationId]
        );
    }

    /**
     * @return AdapterInterface
     */
    public function connection(): AdapterInterface
    {
        return $this->resource->getConnection();
    }

    /**
     * @param string $table
     * @return string
     */
    private function table(string $table): string
    {
        return $this->resource->getTableName($table);
    }

    /**
     * A column as text
     *
     * @param mixed $row
     * @param string $column
     * @return string
     */
    private function text(mixed $row, string $column): string
    {
        $value = is_array($row) ? $row[$column] ?? null : null;

        return is_scalar($value) ? (string) $value : '';
    }
}
