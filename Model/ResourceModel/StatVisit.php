<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Api\Data\VisitKind;
use Hryvinskyi\CookieConsent\Model\Visit\VisitLedgerInterface;
use Hryvinskyi\CookieConsent\Model\Visit\VisitRowsInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * The visit counts on the default connection: visits per UTC day, store view and kind
 *
 * A visit is added by one statement: an insert that meets the primary key adds to the stored count in the same
 * statement, so concurrent reports never lose a count to a read-then-write, and no transaction is needed. That is
 * the whole aggregation: there is no row per report. The table has no foreign key, as the numbers outlive the
 * stores they name, and it holds no personal data.
 *
 * @phpstan-import-type VisitDayRow from VisitRowsInterface
 * @phpstan-import-type VisitStoreRow from VisitRowsInterface
 */
class StatVisit implements VisitLedgerInterface, VisitRowsInterface
{
    public const TABLE = 'hryvinskyi_cookie_consent_stat_visit';

    public const DAY = 'day';
    public const STORE_ID = 'store_id';
    public const KIND = 'kind';
    public const VISITS = 'visits';

    private const UNREADABLE = 'The cookie consent visit column "%s" does not hold a value of its type.';

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @inheritDoc
     */
    public function add(string $day, int $storeId, VisitKind $kind, int $visits): void
    {
        $connection = $this->connection();
        $count = $connection->quoteIdentifier(self::VISITS);
        $sql = sprintf(
            'INSERT INTO %s (%s, %s, %s, %s) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE %s = %s + VALUES(%s)',
            $connection->quoteIdentifier($this->resource->getTableName(self::TABLE)),
            $connection->quoteIdentifier(self::DAY),
            $connection->quoteIdentifier(self::STORE_ID),
            $connection->quoteIdentifier(self::KIND),
            $count,
            $count,
            $count,
            $count
        );
        $connection->query($sql, [$day, $storeId, $kind->value, $visits]);
    }

    /**
     * @inheritDoc
     */
    public function perDay(string $from, string $to, ?int $storeId): array
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from(
                $this->resource->getTableName(self::TABLE),
                ['day' => self::DAY, 'kind' => self::KIND, 'visits' => 'SUM(' . self::VISITS . ')']
            )
            ->where(self::DAY . ' >= ?', $from)
            ->where(self::DAY . ' <= ?', $to)
            ->group([self::DAY, self::KIND])
            ->order([self::DAY, self::KIND]);
        if ($storeId !== null) {
            $select->where(self::STORE_ID . ' = ?', $storeId);
        }

        $rows = [];
        foreach ($connection->fetchAll($select) as $row) {
            $rows[] = [
                'day' => $this->text($row, 'day'),
                'kind' => $this->text($row, 'kind'),
                'visits' => $this->number($row, 'visits'),
            ];
        }

        return $rows;
    }

    /**
     * @inheritDoc
     */
    public function perStore(string $from, string $to): array
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from(
                $this->resource->getTableName(self::TABLE),
                ['store_id' => self::STORE_ID, 'kind' => self::KIND, 'visits' => 'SUM(' . self::VISITS . ')']
            )
            ->where(self::DAY . ' >= ?', $from)
            ->where(self::DAY . ' <= ?', $to)
            ->group([self::STORE_ID, self::KIND])
            ->order([self::STORE_ID, self::KIND]);

        $rows = [];
        foreach ($connection->fetchAll($select) as $row) {
            $rows[] = [
                'store_id' => $this->number($row, 'store_id'),
                'kind' => $this->text($row, 'kind'),
                'visits' => $this->number($row, 'visits'),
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
