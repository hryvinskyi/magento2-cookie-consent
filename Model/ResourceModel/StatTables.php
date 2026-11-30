<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Model\Statistics\StatisticsLedgerInterface;
use Hryvinskyi\CookieConsent\Model\Statistics\StatisticsRowsInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * The two statistics tables on the default connection: decisions per day, store and method, and grants per day,
 * store and category
 *
 * The grant table counts the grants of the decisions with a choice only — accept all, an own choice, reject all — so
 * a category's grants never outnumber those decisions; what a withdrawal or a privacy signal carries is not in it.
 *
 * Both are written together, by increments: an insert that meets the primary key adds its count to the stored one,
 * in the same statement, so concurrent writers never lose a count to a read-then-write. Neither table has a foreign
 * key: the numbers outlive the stores and categories they name. They hold no personal data.
 *
 * @phpstan-import-type StatisticsRow from StatisticsRowsInterface
 * @phpstan-import-type StoreStatisticsRow from StatisticsRowsInterface
 */
class StatTables implements StatisticsLedgerInterface, StatisticsRowsInterface
{
    public const DECISION_TABLE = 'hryvinskyi_cookie_consent_stat_decision';
    public const GRANT_TABLE = 'hryvinskyi_cookie_consent_stat_grant';

    public const DAY = 'day';
    public const STORE_ID = 'store_id';
    public const METHOD = 'method';
    public const DECISIONS = 'decisions';
    public const CATEGORY_CODE = 'category_code';
    public const GRANTS = 'grants';

    /** Rows a single insert carries at most, well within the server's limit on bound values */
    private const ROWS_PER_INSERT = 500;

    private const UNREADABLE = 'The cookie consent statistics column "%s" does not hold a value of its type.';

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @inheritDoc
     */
    public function transactionally(callable $work): int
    {
        $connection = $this->connection();
        $connection->beginTransaction();
        try {
            $result = $work();
            $connection->commit();
        } catch (\Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }

        return $result;
    }

    /**
     * @inheritDoc
     */
    public function addDecisions(array $increments): void
    {
        $rows = [];
        foreach ($increments as $increment) {
            $rows[] = [$increment['day'], $increment['store_id'], $increment['method'], $increment['count']];
        }
        $this->increment(self::DECISION_TABLE, [self::DAY, self::STORE_ID, self::METHOD, self::DECISIONS], $rows);
    }

    /**
     * @inheritDoc
     */
    public function addGrants(array $increments): void
    {
        $rows = [];
        foreach ($increments as $increment) {
            $rows[] = [$increment['day'], $increment['store_id'], $increment['category_code'], $increment['count']];
        }
        $this->increment(self::GRANT_TABLE, [self::DAY, self::STORE_ID, self::CATEGORY_CODE, self::GRANTS], $rows);
    }

    /**
     * @inheritDoc
     */
    public function decisions(string $from, string $to, ?int $storeId): array
    {
        return $this->perDay(self::DECISION_TABLE, self::METHOD, self::DECISIONS, $from, $to, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function grants(string $from, string $to, ?int $storeId): array
    {
        return $this->perDay(self::GRANT_TABLE, self::CATEGORY_CODE, self::GRANTS, $from, $to, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function decisionsPerStore(string $from, string $to): array
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from(
                $this->resource->getTableName(self::DECISION_TABLE),
                ['store_id' => self::STORE_ID, 'key' => self::METHOD, 'count' => 'SUM(' . self::DECISIONS . ')']
            )
            ->where(self::DAY . ' >= ?', $from)
            ->where(self::DAY . ' <= ?', $to)
            ->group([self::STORE_ID, self::METHOD])
            ->order([self::STORE_ID, self::METHOD]);

        $rows = [];
        foreach ($connection->fetchAll($select) as $row) {
            $rows[] = [
                'store_id' => $this->number($row, 'store_id'),
                'key' => $this->text($row, 'key'),
                'count' => $this->number($row, 'count'),
            ];
        }

        return $rows;
    }

    /**
     * Add each row's count to the stored count of its key, inserting the rows that are not there yet
     *
     * @param string $table
     * @param list<string> $columns day, store, key and count, in that order
     * @param list<list<int|string>> $rows values in the order of the columns
     * @return void
     */
    private function increment(string $table, array $columns, array $rows): void
    {
        $connection = $this->connection();
        $count = $connection->quoteIdentifier($columns[3]);
        foreach (array_chunk($rows, self::ROWS_PER_INSERT) as $chunk) {
            $bind = [];
            foreach ($chunk as $row) {
                foreach ($row as $value) {
                    $bind[] = $value;
                }
            }
            $sql = sprintf(
                'INSERT INTO %s (%s) VALUES %s ON DUPLICATE KEY UPDATE %s = %s + VALUES(%s)',
                $connection->quoteIdentifier($this->resource->getTableName($table)),
                implode(', ', array_map([$connection, 'quoteIdentifier'], $columns)),
                implode(', ', array_fill(0, count($chunk), '(?, ?, ?, ?)')),
                $count,
                $count,
                $count
            );
            $connection->query($sql, $bind);
        }
    }

    /**
     * The counts of each day and key in the range, for one store or summed over all
     *
     * @param string $table
     * @param string $keyColumn
     * @param string $countColumn
     * @param string $from
     * @param string $to
     * @param int|null $storeId
     * @return list<StatisticsRow>
     */
    private function perDay(
        string $table,
        string $keyColumn,
        string $countColumn,
        string $from,
        string $to,
        ?int $storeId
    ): array {
        $connection = $this->connection();
        $select = $connection->select()
            ->from(
                $this->resource->getTableName($table),
                ['day' => self::DAY, 'key' => $keyColumn, 'count' => 'SUM(' . $countColumn . ')']
            )
            ->where(self::DAY . ' >= ?', $from)
            ->where(self::DAY . ' <= ?', $to)
            ->group([self::DAY, $keyColumn])
            ->order([self::DAY, $keyColumn]);
        if ($storeId !== null) {
            $select->where(self::STORE_ID . ' = ?', $storeId);
        }

        $rows = [];
        foreach ($connection->fetchAll($select) as $row) {
            $rows[] = [
                'day' => $this->text($row, 'day'),
                'key' => $this->text($row, 'key'),
                'count' => $this->number($row, 'count'),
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
