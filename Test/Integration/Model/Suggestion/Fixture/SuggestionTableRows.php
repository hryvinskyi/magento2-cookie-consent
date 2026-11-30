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
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * Reads and writes the suggestion, observation and tracker tables directly, bypassing the module's own code
 *
 * A test removes exactly what it stored: observations by id, trackers by the test prefix of their pattern, and a
 * seeded tracker it took away is put back as it was, id included.
 */
class SuggestionTableRows
{
    public const TRACKER_PREFIX = '_cc_sug_test_';

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * The suggestion rows of the observation, by advisor, every column as the database returns it
     *
     * @param int $observationId
     * @return array<string, array<string, mixed>>
     */
    public function rows(int $observationId): array
    {
        $connection = $this->connection();
        $rows = $connection->fetchAll(
            $connection->select()
                ->from($this->resource->getTableName(Suggestion::TABLE))
                ->where(Suggestion::OBSERVATION_ID . ' = ?', $observationId)
        );

        $byAdvisor = [];
        foreach ($rows as $row) {
            if (is_array($row) && is_string($row[Suggestion::ADVISOR] ?? null)) {
                $typed = [];
                foreach ($row as $column => $value) {
                    $typed[(string) $column] = $value;
                }
                $byAdvisor[$row[Suggestion::ADVISOR]] = $typed;
            }
        }

        return $byAdvisor;
    }

    /**
     * How many suggestion rows the table holds in all
     *
     * @return int
     */
    public function count(): int
    {
        $connection = $this->connection();
        $count = $connection->fetchOne(
            $connection->select()->from($this->resource->getTableName(Suggestion::TABLE), ['rows' => 'COUNT(*)'])
        );

        return is_numeric($count) ? (int) $count : 0;
    }

    /**
     * Delete every suggestion row of the advisor
     *
     * @param string $advisor
     * @return void
     */
    public function removeAdvisorRows(string $advisor): void
    {
        $this->connection()->delete(
            $this->resource->getTableName(Suggestion::TABLE),
            [Suggestion::ADVISOR . ' = ?' => $advisor]
        );
    }

    /**
     * Delete the observations with these ids; their suggestion rows go with them
     *
     * @param list<int> $ids
     * @return void
     */
    public function removeObservations(array $ids): void
    {
        if ($ids === []) {
            return;
        }
        $this->connection()->delete(
            $this->resource->getTableName(Observation::TABLE),
            [Observation::ID . ' IN (?)' => $ids]
        );
    }

    /**
     * The tracker row of the kind and pattern, every column, or null
     *
     * @param string $kind
     * @param string $pattern
     * @return array<string, mixed>|null
     */
    public function tracker(string $kind, string $pattern): ?array
    {
        $connection = $this->connection();
        $row = $connection->fetchRow(
            $connection->select()
                ->from($this->resource->getTableName(Tracker::TABLE))
                ->where('storage_kind = ?', $kind)
                ->where('pattern = ?', $pattern)
        );
        if (!is_array($row)) {
            return null;
        }
        $typed = [];
        foreach ($row as $column => $value) {
            $typed[(string) $column] = $value;
        }

        return $typed;
    }

    /**
     * Take a tracker away for a test; returns the row to put back, or null when there was none
     *
     * @param string $kind
     * @param string $pattern
     * @return array<string, mixed>|null
     */
    public function takeTracker(string $kind, string $pattern): ?array
    {
        $row = $this->tracker($kind, $pattern);
        if ($row !== null) {
            $this->connection()->delete(
                $this->resource->getTableName(Tracker::TABLE),
                ['tracker_id = ?' => $row['tracker_id']]
            );
        }

        return $row;
    }

    /**
     * Put a tracker row back as it was
     *
     * @param array<string, mixed> $row
     * @return void
     */
    public function putTracker(array $row): void
    {
        $this->connection()->insertOnDuplicate($this->resource->getTableName(Tracker::TABLE), $row);
    }

    /**
     * Store a reviewed manual tracker whose pattern starts with the test prefix
     *
     * @param string $kind
     * @param string $pattern
     * @param string $categoryCode
     * @return void
     */
    public function insertTracker(string $kind, string $pattern, string $categoryCode = 'statistics'): void
    {
        $this->connection()->insert(
            $this->resource->getTableName(Tracker::TABLE),
            [
                'pattern' => $pattern,
                'storage_kind' => $kind,
                'category_code' => $categoryCode,
                'origin' => 'manual',
                'is_reviewed' => 1,
            ]
        );
    }

    /**
     * Delete every tracker whose pattern starts with the test prefix
     *
     * @return void
     */
    public function removeTestTrackers(): void
    {
        $this->connection()->delete(
            $this->resource->getTableName(Tracker::TABLE),
            ['LEFT(pattern, ' . strlen(self::TRACKER_PREFIX) . ') = ?' => self::TRACKER_PREFIX]
        );
    }

    /**
     * Run every cleanup step whatever the others do, then rethrow the first failure
     *
     * A test that changed rows it did not create puts them back even when another step of its cleanup fails.
     *
     * @param list<\Closure(): mixed> $steps
     * @return void
     * @throws \Throwable the first step's failure
     */
    public static function inEveryCase(array $steps): void
    {
        $failure = null;
        foreach ($steps as $step) {
            try {
                $step();
            } catch (\Throwable $e) {
                $failure ??= $e;
            }
        }
        if ($failure !== null) {
            throw $failure;
        }
    }

    /**
     * A column's value as the text the database sent; empty for null
     *
     * @param mixed $value
     * @return string
     */
    public static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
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
}
