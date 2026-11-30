<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Observation\SightingCountsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\SightingPruneRowsInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Observation as ObservationResource;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * The sighting counters: a waiting name's sightings per UTC day, store view and state, its pages, and the browser
 * sessions that reported anything per UTC day and store view
 *
 * Every count is one `INSERT … ON DUPLICATE KEY UPDATE` that adds to the count or starts it, so concurrent reports
 * never lose one another's count. A name's counts are written only through a select of the observation table that
 * finds the name waiting, so a name the inbox does not hold, or holds as declared or ignored, is never counted; the
 * counts of an observation go with it when it is deleted. Whether a name still has room for a new page is checked
 * in the same statement that adds it; two reports adding a new page to one name at the same instant may each find
 * room, and a reader lists at most the most pages anyway. The store view counts have no foreign key: the numbers
 * outlive a deleted store view.
 */
class SightingLedger implements SightingCountsInterface, SightingPruneRowsInterface
{
    public const DAY_TABLE = 'hryvinskyi_cookie_consent_observation_day';
    public const PAGE_TABLE = 'hryvinskyi_cookie_consent_observation_page';
    public const REPORT_TABLE = 'hryvinskyi_cookie_consent_stat_observation_report';

    public const OBSERVATION_ID = 'observation_id';
    public const DAY = 'day';
    public const STORE_ID = 'store_id';
    public const STATE = 'state';
    public const SIGHTINGS = 'sightings';
    public const PATH = 'path';
    public const LAST_SEEN_ON = 'last_seen_on';
    public const REPORTS = 'reports';

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @inheritDoc
     */
    public function addDays(
        StorageKind $kind,
        array $names,
        string $day,
        int $storeId,
        ObservationState $state,
        int $weight
    ): void {
        if ($names === []) {
            return;
        }
        $connection = $this->connection();
        $table = $this->table(self::DAY_TABLE);
        $sql = sprintf(
            'INSERT INTO %1$s (%2$s, %3$s, %4$s, %5$s, %6$s)'
            . ' SELECT observation.%7$s, ?, ?, ?, ? FROM %8$s AS observation WHERE %9$s'
            . ' ON DUPLICATE KEY UPDATE %1$s.%6$s = %1$s.%6$s + ?',
            $table,
            $connection->quoteIdentifier(self::OBSERVATION_ID),
            $connection->quoteIdentifier(self::DAY),
            $connection->quoteIdentifier(self::STORE_ID),
            $connection->quoteIdentifier(self::STATE),
            $connection->quoteIdentifier(self::SIGHTINGS),
            $connection->quoteIdentifier(ObservationResource::ID),
            $this->table(ObservationResource::TABLE),
            $this->waiting($names)
        );
        $connection->query(
            $sql,
            array_merge([$day, $storeId, $state->value, $weight], $this->waitingBind($kind, $names), [$weight])
        );
    }

    /**
     * @inheritDoc
     */
    public function addPages(
        StorageKind $kind,
        array $names,
        string $path,
        string $day,
        int $weight,
        int $maxPages
    ): void {
        if ($names === []) {
            return;
        }
        $connection = $this->connection();
        $table = $this->table(self::PAGE_TABLE);
        $observationId = $connection->quoteIdentifier(self::OBSERVATION_ID);
        $sql = sprintf(
            'INSERT INTO %1$s (%2$s, %3$s, %4$s, %5$s)'
            . ' SELECT observation.%6$s, ?, ?, ? FROM %7$s AS observation WHERE %8$s'
            . ' AND (EXISTS (SELECT 1 FROM %1$s AS kept WHERE kept.%2$s = observation.%6$s AND kept.%3$s = ?)'
            . ' OR (SELECT COUNT(*) FROM %1$s AS kept WHERE kept.%2$s = observation.%6$s) < ?)'
            . ' ON DUPLICATE KEY UPDATE %1$s.%4$s = %1$s.%4$s + ?, %1$s.%5$s = GREATEST(%1$s.%5$s, ?)',
            $table,
            $observationId,
            $connection->quoteIdentifier(self::PATH),
            $connection->quoteIdentifier(self::SIGHTINGS),
            $connection->quoteIdentifier(self::LAST_SEEN_ON),
            $connection->quoteIdentifier(ObservationResource::ID),
            $this->table(ObservationResource::TABLE),
            $this->waiting($names)
        );
        $connection->query(
            $sql,
            array_merge(
                [$path, $weight, $day],
                $this->waitingBind($kind, $names),
                [$path, $maxPages, $weight, $day]
            )
        );
    }

    /**
     * @inheritDoc
     */
    public function addReport(string $day, int $storeId, int $weight): void
    {
        $connection = $this->connection();
        $table = $this->table(self::REPORT_TABLE);
        $reports = $connection->quoteIdentifier(self::REPORTS);
        $sql = sprintf(
            'INSERT INTO %1$s (%2$s, %3$s, %4$s) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE %4$s = %4$s + ?',
            $table,
            $connection->quoteIdentifier(self::DAY),
            $connection->quoteIdentifier(self::STORE_ID),
            $reports
        );
        $connection->query($sql, [$day, $storeId, $weight, $weight]);
    }

    /**
     * @inheritDoc
     */
    public function deleteDaysBefore(string $day, int $limit): int
    {
        return $this->deleteBefore(self::DAY_TABLE, self::DAY, $day, $limit);
    }

    /**
     * @inheritDoc
     */
    public function deletePagesSeenBefore(string $day, int $limit): int
    {
        return $this->deleteBefore(self::PAGE_TABLE, self::LAST_SEEN_ON, $day, $limit);
    }

    /**
     * Delete up to the limit of a table's rows whose day column lies before the day
     *
     * @param string $table
     * @param string $column
     * @param string $day
     * @param int $limit
     * @return int how many were deleted
     */
    private function deleteBefore(string $table, string $column, string $day, int $limit): int
    {
        $connection = $this->connection();
        $sql = sprintf(
            'DELETE FROM %s WHERE %s < ? LIMIT %d',
            $this->table($table),
            $connection->quoteIdentifier($column),
            max(0, $limit)
        );

        return $connection->query($sql, [$day])->rowCount();
    }

    /**
     * The condition that finds the waiting rows of the names, with one placeholder per value
     *
     * @param list<string> $names
     * @return string
     */
    private function waiting(array $names): string
    {
        $connection = $this->connection();

        return sprintf(
            'observation.%s = ? AND observation.%s IN (%s) AND observation.%s = ?',
            $connection->quoteIdentifier(ObservationResource::STORAGE_KIND),
            $connection->quoteIdentifier(ObservationResource::NAME),
            implode(', ', array_fill(0, count($names), '?')),
            $connection->quoteIdentifier(ObservationResource::STATUS)
        );
    }

    /**
     * The values of that condition, in its order
     *
     * @param StorageKind $kind
     * @param list<string> $names
     * @return list<string>
     */
    private function waitingBind(StorageKind $kind, array $names): array
    {
        return array_merge([$kind->value], $names, [ObservationStatus::Waiting->value]);
    }

    /**
     * A table's name with the installation's prefix, quoted
     *
     * @param string $table
     * @return string
     */
    private function table(string $table): string
    {
        return $this->connection()->quoteIdentifier($this->resource->getTableName($table));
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
