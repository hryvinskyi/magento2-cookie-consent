<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Model\Record\RecordChainRowsInterface;
use Hryvinskyi\CookieConsent\Model\Record\RecordRowsInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * The consent record rows in the record table
 *
 * The table has a unique key on the consent id. A row is written by one statement that inserts it or, when the
 * consent id is there already, changes nothing: `INSERT … ON DUPLICATE KEY UPDATE consent_id = consent_id`. A
 * duplicate is not an error to catch, so a caller's transaction is never left holding a failed statement, and
 * the statement's affected-row count says which happened — one for an insert, none for an existing row (the
 * platform's connection does not ask the server to count rows found but unchanged). The server's time is written
 * and read in unix seconds through `FROM_UNIXTIME` and `UNIX_TIMESTAMP` on the connection's UTC session.
 *
 * The store id has no foreign key: a proof outlives a deleted store view. The table has no behaviour beyond insert,
 * lookup and delete, so no model stands in front of it.
 *
 * A history is followed through the unique consent id going back and through the replaced consent's index going
 * forward, the earliest claimant first by record id. A history's rows are deleted by primary key.
 *
 * @phpstan-import-type RecordRow from RecordRowsInterface
 * @phpstan-import-type RecordLink from RecordChainRowsInterface
 */
class Record extends AbstractDb implements RecordRowsInterface, RecordChainRowsInterface
{
    public const TABLE = 'hryvinskyi_cookie_consent_record';

    public const RECORD_ID = 'record_id';
    public const CONSENT_ID = 'consent_id';
    public const REPLACES_ID = 'replaces_id';
    public const STORE_ID = 'store_id';
    public const POLICY_HASH = 'policy_hash';
    public const REVISION = 'revision';
    public const METHOD = 'method';
    public const GRANTED_CODES = 'granted_codes';
    public const DECIDED_AT = 'decided_at';
    public const RECORDED_AT = 'recorded_at';
    public const IP = 'ip';
    public const USER_AGENT = 'user_agent';
    public const IS_TEST = 'is_test';
    public const SOURCE = 'source';
    public const PAGE = 'page';

    /** The columns of a row in the order the insert binds them; the server's time is the only expression */
    private const COLUMNS = [
        self::CONSENT_ID,
        self::REPLACES_ID,
        self::STORE_ID,
        self::POLICY_HASH,
        self::REVISION,
        self::METHOD,
        self::GRANTED_CODES,
        self::DECIDED_AT,
        self::RECORDED_AT,
        self::IP,
        self::USER_AGENT,
        self::IS_TEST,
        self::SOURCE,
        self::PAGE,
    ];

    private const UNREADABLE = 'The consent record column "%s" does not hold a value of its type.';

    /**
     * Bind the resource to its table
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(self::TABLE, self::RECORD_ID);
    }

    /**
     * @inheritDoc
     */
    public function insertUnlessPresent(array $row): bool
    {
        $connection = $this->connection();
        $placeholders = [];
        $bind = [];
        foreach (self::COLUMNS as $column) {
            $placeholders[] = $column === self::RECORDED_AT ? 'FROM_UNIXTIME(?)' : '?';
            $bind[] = $row[$column];
        }
        $consentId = $connection->quoteIdentifier(self::CONSENT_ID);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s) ON DUPLICATE KEY UPDATE %s = %s',
            $connection->quoteIdentifier($this->getMainTable()),
            implode(', ', array_map([$connection, 'quoteIdentifier'], self::COLUMNS)),
            implode(', ', $placeholders),
            $consentId,
            $consentId
        );

        return $connection->query($sql, $bind)->rowCount() === 1;
    }

    /**
     * @inheritDoc
     */
    public function find(string $consentId, bool $lock = false): ?array
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from($this->getMainTable(), $this->rowColumns())
            ->where(self::CONSENT_ID . ' = ?', $consentId)
            ->limit(1)
            ->forUpdate($lock);
        $row = $connection->fetchRow($select);

        return is_array($row) ? $this->typed($row) : null;
    }

    /**
     * @inheritDoc
     */
    public function remove(string $consentId): bool
    {
        return $this->connection()->delete(
            $this->getMainTable(),
            [self::CONSENT_ID . ' = ?' => $consentId]
        ) > 0;
    }

    /**
     * @inheritDoc
     */
    public function link(string $consentId, bool $lock = false): ?array
    {
        $connection = $this->connection();
        $row = $connection->fetchRow(
            $connection->select()
                ->from($this->getMainTable(), [self::RECORD_ID, self::CONSENT_ID, self::REPLACES_ID])
                ->where(self::CONSENT_ID . ' = ?', $consentId)
                ->limit(1)
                ->forUpdate($lock)
        );

        return is_array($row) ? $this->typedLink($row) : null;
    }

    /**
     * @inheritDoc
     */
    public function claimant(string $consentId, bool $lock = false): ?array
    {
        $connection = $this->connection();
        $row = $connection->fetchRow(
            $connection->select()
                ->from($this->getMainTable(), [self::RECORD_ID, self::CONSENT_ID, self::REPLACES_ID])
                ->where(self::REPLACES_ID . ' = ?', $consentId)
                ->order(self::RECORD_ID)
                ->limit(1)
                ->forUpdate($lock)
        );

        return is_array($row) ? $this->typedLink($row) : null;
    }

    /**
     * @inheritDoc
     */
    public function rowsByIds(array $recordIds): array
    {
        if ($recordIds === []) {
            return [];
        }
        $connection = $this->connection();
        $columns = $this->rowColumns();
        $columns[self::RECORD_ID] = self::RECORD_ID;
        $rows = [];
        foreach ($connection->fetchAll(
            $connection->select()
                ->from($this->getMainTable(), $columns)
                ->where(self::RECORD_ID . ' IN (?)', $recordIds)
        ) as $row) {
            if (!is_array($row)) {
                throw new \UnexpectedValueException('A consent record row is not a row.');
            }
            $rows[$this->number($row, self::RECORD_ID)] = $this->typed($row);
        }

        return $rows;
    }

    /**
     * @inheritDoc
     */
    public function deleteIds(array $recordIds): int
    {
        if ($recordIds === []) {
            return 0;
        }

        return $this->connection()->delete($this->getMainTable(), [self::RECORD_ID . ' IN (?)' => $recordIds]);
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
     * The columns a row is read with, the server's time in unix seconds
     *
     * @return array<string, string>
     */
    private function rowColumns(): array
    {
        $columns = array_combine(self::COLUMNS, self::COLUMNS);
        $columns[self::RECORDED_AT] = 'UNIX_TIMESTAMP(' . self::RECORDED_AT . ')';

        return $columns;
    }

    /**
     * A link as the database returned it, each column in its type
     *
     * @param array<mixed> $row
     * @return RecordLink
     */
    private function typedLink(array $row): array
    {
        return [
            self::RECORD_ID => $this->number($row, self::RECORD_ID),
            self::CONSENT_ID => $this->text($row, self::CONSENT_ID),
            self::REPLACES_ID => $this->optionalText($row, self::REPLACES_ID),
        ];
    }

    /**
     * A row as the database returned it, each column in its type
     *
     * @param array<mixed> $row
     * @return RecordRow
     * @throws \UnexpectedValueException when a column holds what its type cannot
     */
    private function typed(array $row): array
    {
        return [
            self::CONSENT_ID => $this->text($row, self::CONSENT_ID),
            self::REPLACES_ID => $this->optionalText($row, self::REPLACES_ID),
            self::STORE_ID => $this->number($row, self::STORE_ID),
            self::POLICY_HASH => $this->text($row, self::POLICY_HASH),
            self::REVISION => $this->number($row, self::REVISION),
            self::METHOD => $this->text($row, self::METHOD),
            self::GRANTED_CODES => $this->text($row, self::GRANTED_CODES),
            self::DECIDED_AT => $this->number($row, self::DECIDED_AT),
            self::RECORDED_AT => $this->number($row, self::RECORDED_AT),
            self::IP => $this->optionalText($row, self::IP),
            self::USER_AGENT => $this->text($row, self::USER_AGENT),
            self::IS_TEST => $this->number($row, self::IS_TEST) === 1 ? 1 : 0,
            self::SOURCE => $this->text($row, self::SOURCE),
            self::PAGE => $this->text($row, self::PAGE),
        ];
    }

    /**
     * A text column
     *
     * @param array<mixed> $row
     * @param string $column
     * @return string
     */
    private function text(array $row, string $column): string
    {
        $value = $row[$column] ?? null;
        if (!is_string($value)) {
            throw new \UnexpectedValueException(sprintf(self::UNREADABLE, $column));
        }

        return $value;
    }

    /**
     * A text column that may be null
     *
     * @param array<mixed> $row
     * @param string $column
     * @return string|null
     */
    private function optionalText(array $row, string $column): ?string
    {
        return ($row[$column] ?? null) === null ? null : $this->text($row, $column);
    }

    /**
     * A whole-number column
     *
     * @param array<mixed> $row
     * @param string $column
     * @return int
     */
    private function number(array $row, string $column): int
    {
        $value = $row[$column] ?? null;
        if (is_int($value)) {
            return $value;
        }

        if (!is_string($value) || !ctype_digit($value)) {
            throw new \UnexpectedValueException(sprintf(self::UNREADABLE, $column));
        }

        return (int) $value;
    }

    /**
     * The connection the record table lives on
     *
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return $this->getConnection()
            ?: throw new \LogicException('The cookie consent record table has no database connection.');
    }
}
