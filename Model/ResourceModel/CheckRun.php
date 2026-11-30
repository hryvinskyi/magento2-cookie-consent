<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Model\Check\CheckOutcome;
use Hryvinskyi\CookieConsent\Model\Check\CheckRunRowsInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * The storefront check run table: one row per run
 *
 * The token's hash is binary and unique, so a token names one run at most. Times are unix seconds from the module's
 * clock. A locked read is `SELECT … FOR UPDATE`, which waits for whoever changes the row and holds it until the
 * transaction ends.
 *
 * @phpstan-import-type CheckRunRow from CheckRunRowsInterface
 */
class CheckRun extends AbstractDb implements CheckRunRowsInterface
{
    public const TABLE = 'hryvinskyi_cookie_consent_check_run';

    public const ID = 'run_id';
    public const STORE_ID = 'store_id';
    public const ADMIN_USER_ID = 'admin_user_id';
    public const TOKEN_HASH = 'token_hash';
    public const STATUS = 'status';
    public const STAGE = 'stage';
    public const FINGERPRINT = 'fingerprint';
    public const OBSERVATIONS = 'observations';
    public const RESULTS = 'results';
    public const CREATED_AT = 'created_at';
    public const REPORTED_AT = 'reported_at';
    public const FINISHED_AT = 'finished_at';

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
    public function insert(array $row): int
    {
        $connection = $this->connection();
        if (!$connection instanceof \Zend_Db_Adapter_Abstract) {
            throw new \LogicException('The storefront check run table is on a connection that hands out no id.');
        }
        $connection->insert($this->getMainTable(), $row);
        $id = $connection->lastInsertId($this->getMainTable());

        return is_numeric($id) ? (int) $id : 0;
    }

    /**
     * @inheritDoc
     */
    public function write(int $runId, array $row): void
    {
        $this->connection()->update($this->getMainTable(), $row, [self::ID . ' = ?' => $runId]);
    }

    /**
     * @inheritDoc
     */
    public function byId(int $runId, bool $lock): ?array
    {
        return $this->one($this->rows()->where(self::ID . ' = ?', $runId), $lock);
    }

    /**
     * @inheritDoc
     */
    public function byTokenHash(string $tokenHash, bool $lock): ?array
    {
        return $this->one($this->rows()->where(self::TOKEN_HASH . ' = ?', $tokenHash), $lock);
    }

    /**
     * @inheritDoc
     */
    public function stopRunning(int $storeId, int $now): void
    {
        $this->connection()->update(
            $this->getMainTable(),
            [self::STATUS => CheckOutcome::Stopped->value, self::FINISHED_AT => $now],
            [self::STORE_ID . ' = ?' => $storeId, self::STATUS . ' = ?' => CheckOutcome::Running->value]
        );
    }

    /**
     * @inheritDoc
     */
    public function latestFinished(int $storeId): ?array
    {
        return $this->one(
            $this->rows()
                ->where(self::STORE_ID . ' = ?', $storeId)
                ->where(self::STATUS . ' = ?', CheckOutcome::Finished->value)
                ->order([self::CREATED_AT . ' DESC', self::ID . ' DESC'])
                ->limit(1),
            false
        );
    }

    /**
     * @inheritDoc
     */
    public function prune(int $before): int
    {
        $connection = $this->connection();
        $newest = $connection->select()
            ->from(
                ['newest' => $connection->select()
                    ->from($this->getMainTable(), ['kept_id' => 'MAX(' . self::ID . ')'])
                    ->where(self::STATUS . ' = ?', CheckOutcome::Finished->value)
                    ->group(self::STORE_ID)],
                ['kept_id']
            );

        // The kept ids are read through a derived table: the database refuses a subquery on the table it deletes from.
        return $connection->delete($this->getMainTable(), [
            self::CREATED_AT . ' < ?' => $before,
            self::ID . ' NOT IN (' . $newest->assemble() . ')',
        ]);
    }

    /**
     * @inheritDoc
     */
    public function transactional(callable $work): mixed
    {
        $connection = $this->connection();
        $connection->beginTransaction();
        try {
            $result = $work();
            $connection->commit();
        } catch (\Throwable $e) {
            $connection->rollBack();
            throw $e;
        }

        return $result;
    }

    /**
     * Every column of the table
     *
     * @return Select
     */
    private function rows(): Select
    {
        return $this->connection()->select()->from($this->getMainTable());
    }

    /**
     * The one row a select finds, typed
     *
     * @param Select $select
     * @param bool $lock
     * @return CheckRunRow|null
     */
    private function one(Select $select, bool $lock): ?array
    {
        $row = $this->connection()->fetchRow($select->forUpdate($lock));
        if (!is_array($row)) {
            return null;
        }

        return [
            'run_id' => $this->intOf($row[self::ID] ?? null),
            'store_id' => $this->intOf($row[self::STORE_ID] ?? null),
            'admin_user_id' => $this->intOf($row[self::ADMIN_USER_ID] ?? null),
            'token_hash' => $this->stringOf($row[self::TOKEN_HASH] ?? null),
            'status' => $this->stringOf($row[self::STATUS] ?? null),
            'stage' => $this->stringOf($row[self::STAGE] ?? null),
            'fingerprint' => $this->stringOf($row[self::FINGERPRINT] ?? null),
            'observations' => $this->stringOf($row[self::OBSERVATIONS] ?? null),
            'results' => $this->stringOf($row[self::RESULTS] ?? null),
            'created_at' => $this->intOf($row[self::CREATED_AT] ?? null),
            'reported_at' => $this->nullableIntOf($row[self::REPORTED_AT] ?? null),
            'finished_at' => $this->nullableIntOf($row[self::FINISHED_AT] ?? null),
        ];
    }

    /**
     * The adapter of the connection
     *
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return $this->getConnection()
            ?: throw new \LogicException('The storefront check run table has no database connection.');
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
