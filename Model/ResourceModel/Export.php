<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Api\Data\RecordExportStatus;
use Hryvinskyi\CookieConsent\Model\Export\ExportJobRowsInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * The record export table: one row per export
 *
 * The time columns are timestamps written from the module's clock and read in unix seconds through `UNIX_TIMESTAMP`
 * on the connection's UTC session. A guarded write is one `UPDATE` whose condition holds what the writer read, so
 * of two writers that read the same row only the first changes it: the second finds no row to change. A locked read
 * is `SELECT … FOR UPDATE` on the (admin user, status) index; when it finds nothing it locks the gap where a match
 * would go, so a second start by the same person waits until the first one's transaction ends.
 *
 * @phpstan-import-type ExportRow from ExportJobRowsInterface
 */
class Export extends AbstractDb implements ExportJobRowsInterface
{
    public const TABLE = 'hryvinskyi_cookie_consent_record_export';

    public const ID = 'export_id';
    public const ADMIN_USER_ID = 'admin_user_id';
    public const STATUS = 'status';
    public const FILTERS = 'filters';
    public const TOTAL = 'total';
    public const TOTAL_CAPPED = 'total_capped';
    public const DONE = 'done';
    public const CURSOR_ID = 'cursor_id';
    public const FILE = 'file';
    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = 'updated_at';
    public const READY_AT = 'ready_at';
    public const EXPIRES_AT = 'expires_at';

    private const STAMP_FORMAT = 'Y-m-d H:i:s';
    private const ACTIVE = [RecordExportStatus::Queued->value, RecordExportStatus::Running->value];
    private const FINAL = [
        RecordExportStatus::Ready->value,
        RecordExportStatus::Cancelled->value,
        RecordExportStatus::Failed->value,
    ];

    /**
     * Bind the resource to its table
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(self::TABLE, self::ID);
    }

    /**
     * @inheritDoc
     */
    public function insert(int $adminUserId, string $filters, int $total, bool $totalCapped, int $now): int
    {
        $connection = $this->connection();
        if (!$connection instanceof \Zend_Db_Adapter_Abstract) {
            throw new \LogicException('The record export table is on a connection that hands out no id.');
        }
        $connection->insert($this->getMainTable(), [
            self::ADMIN_USER_ID => $adminUserId,
            self::STATUS => RecordExportStatus::Queued->value,
            self::FILTERS => $filters,
            self::TOTAL => $total,
            self::TOTAL_CAPPED => $totalCapped ? 1 : 0,
            self::DONE => 0,
            self::CREATED_AT => $this->stamp($now),
            self::UPDATED_AT => $this->stamp($now),
        ]);
        $id = $connection->lastInsertId($this->getMainTable());

        return is_numeric($id) ? (int) $id : 0;
    }

    /**
     * @inheritDoc
     */
    public function byId(int $exportId): ?array
    {
        return $this->one($this->rows()->where(self::ID . ' = ?', $exportId));
    }

    /**
     * @inheritDoc
     */
    public function active(int $adminUserId, bool $lock = false): ?array
    {
        return $this->one(
            $this->rows()
                ->where(self::ADMIN_USER_ID . ' = ?', $adminUserId)
                ->where(self::STATUS . ' IN (?)', self::ACTIVE)
                ->order(self::ID . ' ' . Select::SQL_DESC)
                ->limit(1)
                ->forUpdate($lock)
        );
    }

    /**
     * @inheritDoc
     */
    public function latest(int $adminUserId): ?array
    {
        return $this->one(
            $this->rows()
                ->where(self::ADMIN_USER_ID . ' = ?', $adminUserId)
                ->order(self::ID . ' ' . Select::SQL_DESC)
                ->limit(1)
        );
    }

    /**
     * @inheritDoc
     */
    public function claimable(int $staleBefore): ?array
    {
        $connection = $this->connection();
        $queued = $connection->quoteInto(self::STATUS . ' = ?', RecordExportStatus::Queued->value);
        $stopped = $connection->quoteInto(self::STATUS . ' = ?', RecordExportStatus::Running->value)
            . ' AND ' . $connection->quoteInto(self::UPDATED_AT . ' < ?', $this->stamp($staleBefore));

        return $this->one(
            $this->rows()
                ->where('(' . $queued . ') OR (' . $stopped . ')')
                ->order(self::ID . ' ' . Select::SQL_ASC)
                ->limit(1)
        );
    }

    /**
     * @inheritDoc
     */
    public function claim(int $exportId, RecordExportStatus $seenStatus, int $seenUpdatedAt, int $now): bool
    {
        return $this->connection()->update(
            $this->getMainTable(),
            [self::STATUS => RecordExportStatus::Running->value, self::UPDATED_AT => $this->stamp($now)],
            [
                self::ID . ' = ?' => $exportId,
                self::STATUS . ' = ?' => $seenStatus->value,
                self::UPDATED_AT . ' = ?' => $this->stamp($seenUpdatedAt),
            ]
        ) === 1;
    }

    /**
     * @inheritDoc
     */
    public function startFile(int $exportId, int $heldAt, string $file, int $now): bool
    {
        return $this->held($exportId, $heldAt, [
            self::FILE => $file,
            self::CURSOR_ID => null,
            self::DONE => 0,
            self::UPDATED_AT => $this->stamp($now),
        ]);
    }

    /**
     * @inheritDoc
     */
    public function progress(int $exportId, int $heldAt, int $done, int $cursor, int $now): bool
    {
        return $this->held($exportId, $heldAt, [
            self::DONE => $done,
            self::CURSOR_ID => $cursor,
            self::UPDATED_AT => $this->stamp($now),
        ]);
    }

    /**
     * @inheritDoc
     */
    public function release(int $exportId, int $heldAt, int $now): bool
    {
        return $this->held($exportId, $heldAt, [
            self::STATUS => RecordExportStatus::Queued->value,
            self::UPDATED_AT => $this->stamp($now),
        ]);
    }

    /**
     * @inheritDoc
     */
    public function finish(int $exportId, int $heldAt, int $now, int $expiresAt): bool
    {
        return $this->held($exportId, $heldAt, [
            self::STATUS => RecordExportStatus::Ready->value,
            self::UPDATED_AT => $this->stamp($now),
            self::READY_AT => $this->stamp($now),
            self::EXPIRES_AT => $this->stamp($expiresAt),
        ]);
    }

    /**
     * @inheritDoc
     */
    public function fail(int $exportId, int $heldAt, int $now): bool
    {
        return $this->held($exportId, $heldAt, [
            self::STATUS => RecordExportStatus::Failed->value,
            self::UPDATED_AT => $this->stamp($now),
        ]);
    }

    /**
     * @inheritDoc
     */
    public function cancel(int $exportId, int $adminUserId, int $now): bool
    {
        return $this->connection()->update(
            $this->getMainTable(),
            [self::STATUS => RecordExportStatus::Cancelled->value, self::UPDATED_AT => $this->stamp($now)],
            [
                self::ID . ' = ?' => $exportId,
                self::ADMIN_USER_ID . ' = ?' => $adminUserId,
                self::STATUS . ' IN (?)' => self::ACTIVE,
            ]
        ) === 1;
    }

    /**
     * @inheritDoc
     */
    public function expired(int $now): array
    {
        return $this->all(
            $this->rows()
                ->where(self::STATUS . ' = ?', RecordExportStatus::Ready->value)
                ->where(self::EXPIRES_AT . ' <= ?', $this->stamp($now))
        );
    }

    /**
     * @inheritDoc
     */
    public function finishedBefore(int $before): array
    {
        return $this->all(
            $this->rows()
                ->where(self::STATUS . ' IN (?)', self::FINAL)
                ->where(self::UPDATED_AT . ' < ?', $this->stamp($before))
        );
    }

    /**
     * @inheritDoc
     */
    public function files(): array
    {
        $connection = $this->connection();
        $files = [];
        foreach ($connection->fetchCol(
            $connection->select()->from($this->getMainTable(), [self::FILE])->where(self::FILE . ' IS NOT NULL')
        ) as $file) {
            if (is_string($file)) {
                $files[] = $file;
            }
        }

        return $files;
    }

    /**
     * @inheritDoc
     */
    public function deleteIds(array $exportIds): int
    {
        if ($exportIds === []) {
            return 0;
        }

        return $this->connection()->delete($this->getMainTable(), [self::ID . ' IN (?)' => $exportIds]);
    }

    /**
     * @inheritDoc
     */
    public function openTransaction(): void
    {
        $this->connection()->beginTransaction();
    }

    /**
     * @inheritDoc
     */
    public function commitTransaction(): void
    {
        $this->connection()->commit();
    }

    /**
     * @inheritDoc
     */
    public function rollBackTransaction(): void
    {
        $this->connection()->rollBack();
    }

    /**
     * Write a running export's columns if the run still holds it
     *
     * @param int $exportId
     * @param int $heldAt the heartbeat the run wrote last
     * @param array<string,int|string|null> $columns
     * @return bool
     */
    private function held(int $exportId, int $heldAt, array $columns): bool
    {
        return $this->connection()->update(
            $this->getMainTable(),
            $columns,
            [
                self::ID . ' = ?' => $exportId,
                self::STATUS . ' = ?' => RecordExportStatus::Running->value,
                self::UPDATED_AT . ' = ?' => $this->stamp($heldAt),
            ]
        ) === 1;
    }

    /**
     * Every column, the times in unix seconds
     *
     * @return Select
     */
    private function rows(): Select
    {
        return $this->connection()->select()->from($this->getMainTable(), [
            self::ID,
            self::ADMIN_USER_ID,
            self::STATUS,
            self::FILTERS,
            self::TOTAL,
            self::TOTAL_CAPPED,
            self::DONE,
            self::CURSOR_ID,
            self::FILE,
            self::CREATED_AT => 'UNIX_TIMESTAMP(' . self::CREATED_AT . ')',
            self::UPDATED_AT => 'UNIX_TIMESTAMP(' . self::UPDATED_AT . ')',
            self::READY_AT => 'UNIX_TIMESTAMP(' . self::READY_AT . ')',
            self::EXPIRES_AT => 'UNIX_TIMESTAMP(' . self::EXPIRES_AT . ')',
        ]);
    }

    /**
     * The one row a select finds, typed
     *
     * @param Select $select
     * @return ExportRow|null
     */
    private function one(Select $select): ?array
    {
        $row = $this->connection()->fetchRow($select);

        return is_array($row) ? $this->typed($row) : null;
    }

    /**
     * Every row a select finds, typed
     *
     * @param Select $select
     * @return list<ExportRow>
     */
    private function all(Select $select): array
    {
        $rows = [];
        foreach ($this->connection()->fetchAll($select) as $row) {
            if (is_array($row)) {
                $rows[] = $this->typed($row);
            }
        }

        return $rows;
    }

    /**
     * A fetched row with each column in its type
     *
     * @param array<mixed> $row
     * @return ExportRow
     */
    private function typed(array $row): array
    {
        $file = $row[self::FILE] ?? null;

        return [
            'export_id' => $this->intOf($row[self::ID] ?? null),
            'admin_user_id' => $this->intOf($row[self::ADMIN_USER_ID] ?? null),
            'status' => $this->stringOf($row[self::STATUS] ?? null),
            'filters' => $this->stringOf($row[self::FILTERS] ?? null),
            'total' => $this->intOf($row[self::TOTAL] ?? null),
            'total_capped' => $this->intOf($row[self::TOTAL_CAPPED] ?? null) === 1,
            'done' => $this->intOf($row[self::DONE] ?? null),
            'cursor_id' => $this->nullableIntOf($row[self::CURSOR_ID] ?? null),
            'file' => is_string($file) ? $file : null,
            'created_at' => $this->intOf($row[self::CREATED_AT] ?? null),
            'updated_at' => $this->intOf($row[self::UPDATED_AT] ?? null),
            'ready_at' => $this->nullableIntOf($row[self::READY_AT] ?? null),
            'expires_at' => $this->nullableIntOf($row[self::EXPIRES_AT] ?? null),
        ];
    }

    /**
     * A time as the timestamp columns take it on the UTC session
     *
     * @param int $time unix seconds
     * @return string
     */
    private function stamp(int $time): string
    {
        return gmdate(self::STAMP_FORMAT, $time);
    }

    /**
     * The adapter of the connection
     *
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return $this->getConnection()
            ?: throw new \LogicException('The record export table has no database connection.');
    }

    /**
     * A numeric column as an integer
     *
     * @param mixed $value
     * @return int
     */
    private function intOf(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * A nullable numeric column as an integer or null
     *
     * @param mixed $value
     * @return int|null
     */
    private function nullableIntOf(mixed $value): ?int
    {
        return $value === null ? null : $this->intOf($value);
    }

    /**
     * A text column as a string
     *
     * @param mixed $value
     * @return string
     */
    private function stringOf(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
