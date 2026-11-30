<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture;

use Hryvinskyi\CookieConsent\Model\ResourceModel\Observation;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Suggestion;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker;
use Hryvinskyi\CookieConsent\Model\ResourceModel\TrackerChange;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * Reads and writes what automatic declaration touches — observations, trackers, the day stamped on a suggestion —
 * directly, bypassing the module's own code
 *
 * Every tracker a test makes has a pattern that starts with one of the test prefixes, so a test removes exactly
 * what it made; the seeded trackers are never touched.
 */
class DecidingTableRows
{
    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * The observation row, every column as the database returns it, or null
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function observation(int $id): ?array
    {
        $connection = $this->connection();

        return $this->typed($connection->fetchRow(
            $connection->select()
                ->from($this->resource->getTableName(Observation::TABLE))
                ->where(Observation::ID . ' = ?', $id)
        ));
    }

    /**
     * The ids of the observations whose name starts with the prefix, oldest first
     *
     * @param string $prefix
     * @return list<int>
     */
    public function idsNamed(string $prefix): array
    {
        $connection = $this->connection();
        $ids = [];
        foreach ($connection->fetchCol(
            $connection->select()
                ->from($this->resource->getTableName(Observation::TABLE), [Observation::ID])
                ->where('LEFT(' . Observation::NAME . ', ' . strlen($prefix) . ') = ?', $prefix)
                ->order(Observation::ID . ' ASC')
        ) as $id) {
            if (is_numeric($id)) {
                $ids[] = (int) $id;
            }
        }

        return $ids;
    }

    /**
     * Change columns of an observation row as an earlier request would have left it
     *
     * @param int $id
     * @param array<string, int|string|null> $columns
     * @return void
     */
    public function changeObservation(int $id, array $columns): void
    {
        $this->connection()->update(
            $this->resource->getTableName(Observation::TABLE),
            $columns,
            [Observation::ID . ' = ?' => $id]
        );
    }

    /**
     * The tracker row with the id, every column, or null
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function tracker(int $id): ?array
    {
        $connection = $this->connection();

        return $this->typed($connection->fetchRow(
            $connection->select()
                ->from($this->resource->getTableName(Tracker::TABLE))
                ->where('tracker_id = ?', $id)
        ));
    }

    /**
     * The tracker rows of the cookie kind with exactly this pattern
     *
     * @param string $pattern
     * @return int how many
     */
    public function cookieTrackers(string $pattern): int
    {
        $connection = $this->connection();
        $count = $connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName(Tracker::TABLE), ['trackers' => 'COUNT(*)'])
                ->where('storage_kind = ?', 'cookie')
                ->where('pattern = ?', $pattern)
        );

        return is_numeric($count) ? (int) $count : 0;
    }

    /**
     * Store a cookie tracker as a person would have typed it: reviewed, by hand
     *
     * @param string $pattern starting with a test prefix
     * @param string $provider
     * @param string $categoryCode
     * @return int its id
     */
    public function insertReviewedTracker(string $pattern, string $provider, string $categoryCode = 'statistics'): int
    {
        $connection = $this->connection();
        $table = $this->resource->getTableName(Tracker::TABLE);
        $connection->insert(
            $table,
            [
                'pattern' => $pattern,
                'storage_kind' => 'cookie',
                'category_code' => $categoryCode,
                'provider' => $provider,
                'origin' => 'manual',
                'is_reviewed' => 1,
            ]
        );
        $id = $connection->fetchOne(
            $connection->select()
                ->from($table, ['tracker_id'])
                ->where('storage_kind = ?', 'cookie')
                ->where('pattern = ?', $pattern)
        );

        return is_numeric($id) ? (int) $id : 0;
    }

    /**
     * Delete every tracker whose pattern starts with the prefix, and the change journal's entries for them
     *
     * A tracker deleted here bypasses the module, which would journal its removal; an entry left behind would count
     * as a tracker added after the current revision in every later test that reads the journal, so the entries go
     * with the trackers.
     *
     * @param string $prefix a test prefix
     * @return void
     */
    public function removeTrackersStartingWith(string $prefix): void
    {
        $connection = $this->connection();
        $connection->delete(
            $this->resource->getTableName(Tracker::TABLE),
            ['LEFT(pattern, ' . strlen($prefix) . ') = ?' => $prefix]
        );
        $connection->delete(
            $this->resource->getTableName(TrackerChange::TABLE),
            ['LEFT(' . TrackerChange::PATTERN . ', ' . strlen($prefix) . ') = ?' => $prefix]
        );
    }

    /**
     * The day stamped on the advisor's row as the day its suggestion was declared without a person; null for none
     *
     * @param int $observationId
     * @param string $advisor
     * @return string|null
     */
    public function autoDeclaredOn(int $observationId, string $advisor): ?string
    {
        $connection = $this->connection();
        $day = (string) $connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName(Suggestion::TABLE), [Suggestion::AUTO_DECLARED_ON])
                ->where(Suggestion::OBSERVATION_ID . ' = ?', $observationId)
                ->where(Suggestion::ADVISOR . ' = ?', $advisor)
        );

        return $day === '' ? null : $day;
    }

    /**
     * How many suggestion rows carry the day as the day they were declared without a person
     *
     * @param string $day YYYY-MM-DD
     * @return int
     */
    public function autoDeclaredCountOn(string $day): int
    {
        $connection = $this->connection();
        $count = $connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName(Suggestion::TABLE), ['declared' => 'COUNT(*)'])
                ->where(Suggestion::AUTO_DECLARED_ON . ' = ?', $day)
        );

        return is_numeric($count) ? (int) $count : 0;
    }

    /**
     * The connection the tables live on
     *
     * @return AdapterInterface
     */
    public function connection(): AdapterInterface
    {
        return $this->resource->getConnection();
    }

    /**
     * A fetched row with its column names as strings; null for none
     *
     * @param mixed $row
     * @return array<string, mixed>|null
     */
    private function typed(mixed $row): ?array
    {
        if (!is_array($row)) {
            return null;
        }
        $typed = [];
        foreach ($row as $column => $value) {
            $typed[(string) $column] = $value;
        }

        return $typed;
    }
}
