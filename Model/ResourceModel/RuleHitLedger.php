<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Model\ResourceModel\Rule as RuleResource;
use Hryvinskyi\CookieConsent\Model\Rule\BlockingRule;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitCountsInterface;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitPruneRowsInterface;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitRowsInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * The rule hit counters: a stored rule's hits per UTC day and store view, the addresses it held back with their
 * pages, and the sessions that sent a first hit report per UTC day and store view
 *
 * Every count is one `INSERT … ON DUPLICATE KEY UPDATE` that adds to the count or starts it, so concurrent reports
 * never lose one another's count. A rule's counts are written only through a select of the rule table that finds the
 * id, so an id that names no stored rule is never counted, and the counts of a rule go with it when it is deleted.
 * Whether a rule still has room for a new address is checked in the same statement that adds it; two reports adding
 * a new address to one rule at the same instant may each find room, and a reader lists at most the most addresses
 * anyway.
 *
 * An address is keyed by its binary SHA-256 hash, so two addresses that differ only in letter case stay two however
 * the text column compares. It keeps its pages as one list of paths separated by a line feed — a page path holds no
 * control character, so the separator never occurs inside one — compared byte by byte. The update assigns the count
 * of other pages before the list, because each assignment of the statement sees the columns the previous ones
 * wrote. The store view counts have no foreign key: the numbers outlive a deleted store view.
 *
 * @phpstan-import-type HitTotals from HitRowsInterface
 * @phpstan-import-type SeenRow from HitRowsInterface
 */
class RuleHitLedger implements HitCountsInterface, HitRowsInterface, HitPruneRowsInterface
{
    public const HIT_TABLE = 'hryvinskyi_cookie_consent_stat_rule_hit';
    public const SEEN_TABLE = 'hryvinskyi_cookie_consent_rule_seen';
    public const REPORT_TABLE = 'hryvinskyi_cookie_consent_stat_hit_report';

    public const DAY = 'day';
    public const STORE_ID = 'store_id';
    public const RULE_ID = 'rule_id';
    public const HITS = 'hits';
    public const ADDRESS_HASH = 'address_hash';
    public const ADDRESS = 'address';
    public const PATHS = 'paths';
    public const MORE_PATHS = 'more_paths';
    public const SIGHTINGS = 'sightings';
    public const LAST_SEEN_ON = 'last_seen_on';
    public const REPORTS = 'reports';

    /** What separates the paths of an address in its list */
    public const PATH_SEPARATOR = "\n";

    /** The hash an address is keyed by: binary SHA-256, 32 bytes */
    private const ADDRESS_HASH_ALGORITHM = 'sha256';

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @inheritDoc
     */
    public function addHits(string $day, int $storeId, array $ruleIds, int $weight): void
    {
        if ($ruleIds === []) {
            return;
        }
        $connection = $this->connection();
        $sql = sprintf(
            'INSERT INTO %1$s (%2$s, %3$s, %4$s, %5$s)'
            . ' SELECT ?, ?, stored.%6$s, ? FROM %7$s AS stored WHERE stored.%6$s IN (%8$s)'
            . ' ON DUPLICATE KEY UPDATE %1$s.%5$s = %1$s.%5$s + ?',
            $this->table(self::HIT_TABLE),
            $connection->quoteIdentifier(self::DAY),
            $connection->quoteIdentifier(self::STORE_ID),
            $connection->quoteIdentifier(self::RULE_ID),
            $connection->quoteIdentifier(self::HITS),
            $connection->quoteIdentifier(BlockingRule::ID),
            $this->table(RuleResource::TABLE),
            implode(', ', array_fill(0, count($ruleIds), '?'))
        );
        $connection->query($sql, array_merge([$day, $storeId, $weight], $ruleIds, [$weight]));
    }

    /**
     * @inheritDoc
     */
    public function addSeen(
        int $ruleId,
        string $address,
        string $path,
        string $day,
        int $weight,
        int $maxAddresses,
        int $maxPaths
    ): void {
        $connection = $this->connection();
        $table = $this->table(self::SEEN_TABLE);
        $ruleColumn = $connection->quoteIdentifier(self::RULE_ID);
        $hashColumn = $connection->quoteIdentifier(self::ADDRESS_HASH);
        $pathsColumn = $table . '.' . $connection->quoteIdentifier(self::PATHS);
        $moreColumn = $table . '.' . $connection->quoteIdentifier(self::MORE_PATHS);
        $known = sprintf(
            '(LOCATE(CONCAT(CHAR(10), ?, CHAR(10)), CONCAT(CHAR(10), %1$s, CHAR(10))) > 0)',
            $pathsColumn
        );
        $kept = sprintf(
            "IF(%1\$s = '', 0, LENGTH(%1\$s) - LENGTH(REPLACE(%1\$s, CHAR(10), '')) + 1)",
            $pathsColumn
        );
        $sql = sprintf(
            'INSERT INTO %1$s (%2$s, %3$s, %14$s, %4$s, %5$s, %6$s, %7$s)'
            . ' SELECT stored.%8$s, ?, ?, ?, 0, ?, ? FROM %9$s AS stored WHERE stored.%8$s = ?'
            . ' AND (EXISTS (SELECT 1 FROM %1$s AS kept WHERE kept.%2$s = stored.%8$s AND kept.%3$s = ?)'
            . ' OR (SELECT COUNT(*) FROM %1$s AS kept WHERE kept.%2$s = stored.%8$s) < ?)'
            . ' ON DUPLICATE KEY UPDATE'
            . " %10\$s = %10\$s + IF(? <> '' AND NOT %12\$s AND %13\$s >= ?, 1, 0),"
            . " %11\$s = IF(? = '' OR %12\$s OR %13\$s >= ?, %11\$s,"
            . " IF(%11\$s = '', ?, CONCAT(%11\$s, CHAR(10), ?))),"
            . ' %1$s.%6$s = %1$s.%6$s + ?,'
            . ' %1$s.%7$s = GREATEST(%1$s.%7$s, ?)',
            $table,
            $ruleColumn,
            $hashColumn,
            $connection->quoteIdentifier(self::PATHS),
            $connection->quoteIdentifier(self::MORE_PATHS),
            $connection->quoteIdentifier(self::SIGHTINGS),
            $connection->quoteIdentifier(self::LAST_SEEN_ON),
            $connection->quoteIdentifier(BlockingRule::ID),
            $this->table(RuleResource::TABLE),
            $moreColumn,
            $pathsColumn,
            $known,
            $kept,
            $connection->quoteIdentifier(self::ADDRESS)
        );
        $hash = hash(self::ADDRESS_HASH_ALGORITHM, $address, true);
        $connection->query($sql, [
            $hash, $address, $path, $weight, $day, $ruleId,
            $hash, $maxAddresses,
            $path, $path, $maxPaths,
            $path, $path, $maxPaths, $path, $path,
            $weight,
            $day,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function addReport(string $day, int $storeId, int $weight): void
    {
        $connection = $this->connection();
        $reports = $connection->quoteIdentifier(self::REPORTS);
        $sql = sprintf(
            'INSERT INTO %1$s (%2$s, %3$s, %4$s) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE %4$s = %4$s + ?',
            $this->table(self::REPORT_TABLE),
            $connection->quoteIdentifier(self::DAY),
            $connection->quoteIdentifier(self::STORE_ID),
            $reports
        );
        $connection->query($sql, [$day, $storeId, $weight, $weight]);
    }

    /**
     * @inheritDoc
     */
    public function hits(string $periodFrom, string $staleFrom): array
    {
        $connection = $this->connection();
        $day = $connection->quoteIdentifier(self::DAY);
        $hits = $connection->quoteIdentifier(self::HITS);
        $rule = $connection->quoteIdentifier(self::RULE_ID);
        $sql = sprintf(
            'SELECT %1$s AS rule_id, SUM(IF(%2$s >= ?, %3$s, 0)) AS period_total,'
            . ' SUM(IF(%2$s >= ?, %3$s, 0)) AS stale_total'
            . ' FROM %4$s WHERE %2$s >= LEAST(?, ?) GROUP BY %1$s',
            $rule,
            $day,
            $hits,
            $this->table(self::HIT_TABLE)
        );

        $totals = [];
        foreach ($connection->fetchAll($sql, [$periodFrom, $staleFrom, $periodFrom, $staleFrom]) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $totals[$this->intOf($row['rule_id'] ?? null)] = [
                'period' => $this->intOf($row['period_total'] ?? null),
                'stale' => $this->intOf($row['stale_total'] ?? null),
            ];
        }

        return $totals;
    }

    /**
     * @inheritDoc
     */
    public function reports(string $periodFrom, string $staleFrom): array
    {
        $connection = $this->connection();
        $day = $connection->quoteIdentifier(self::DAY);
        $reports = $connection->quoteIdentifier(self::REPORTS);
        $sql = sprintf(
            'SELECT SUM(IF(%1$s >= ?, %2$s, 0)) AS period_total, SUM(IF(%1$s >= ?, %2$s, 0)) AS stale_total'
            . ' FROM %3$s WHERE %1$s >= LEAST(?, ?)',
            $day,
            $reports,
            $this->table(self::REPORT_TABLE)
        );
        $row = $connection->fetchRow($sql, [$periodFrom, $staleFrom, $periodFrom, $staleFrom]);
        $row = is_array($row) ? $row : [];

        return [
            'period' => $this->intOf($row['period_total'] ?? null),
            'stale' => $this->intOf($row['stale_total'] ?? null),
        ];
    }

    /**
     * @inheritDoc
     */
    public function seen(string $since): array
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from($this->resource->getTableName(self::SEEN_TABLE), [
                self::RULE_ID,
                self::ADDRESS,
                self::PATHS,
                self::MORE_PATHS,
                self::SIGHTINGS,
                self::LAST_SEEN_ON,
            ])
            ->where(self::LAST_SEEN_ON . ' >= ?', $since)
            ->order([
                self::RULE_ID . ' ASC',
                self::SIGHTINGS . ' DESC',
                self::LAST_SEEN_ON . ' DESC',
                self::ADDRESS . ' ASC',
            ]);

        $seen = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $seen[$this->intOf($row[self::RULE_ID] ?? null)][] = $this->seenRow($row);
        }

        return $seen;
    }

    /**
     * @inheritDoc
     */
    public function deleteHitsBefore(string $day, int $limit): int
    {
        return $this->deleteBefore(self::HIT_TABLE, self::DAY, $day, $limit);
    }

    /**
     * @inheritDoc
     */
    public function deleteReportsBefore(string $day, int $limit): int
    {
        return $this->deleteBefore(self::REPORT_TABLE, self::DAY, $day, $limit);
    }

    /**
     * @inheritDoc
     */
    public function deleteSeenBefore(string $day, int $limit): int
    {
        return $this->deleteBefore(self::SEEN_TABLE, self::LAST_SEEN_ON, $day, $limit);
    }

    /**
     * One held-back address as the reader takes it
     *
     * @param array<mixed> $row
     * @return SeenRow
     */
    private function seenRow(array $row): array
    {
        $paths = $this->stringOf($row[self::PATHS] ?? null);

        return [
            'address' => $this->stringOf($row[self::ADDRESS] ?? null),
            'paths' => $paths === '' ? [] : explode(self::PATH_SEPARATOR, $paths),
            'more_paths' => $this->intOf($row[self::MORE_PATHS] ?? null),
            'sightings' => $this->intOf($row[self::SIGHTINGS] ?? null),
            'last_seen_on' => $this->stringOf($row[self::LAST_SEEN_ON] ?? null),
        ];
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
     * A whole number the database returned; 0 for anything else
     *
     * @param mixed $value
     * @return int
     */
    private function intOf(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }

        return is_string($value) && is_numeric($value) ? (int) $value : 0;
    }

    /**
     * A text the database returned; empty for anything else
     *
     * @param mixed $value
     * @return string
     */
    private function stringOf(mixed $value): string
    {
        return is_string($value) ? $value : '';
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
