<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Model\Revision\RevisionHistoryInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Adapter\DuplicateException;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * The revision history in the revision table
 *
 * The revision column is the table's identity and its primary key, so the database hands out each appended number:
 * it never hands one out twice, also when the insert that took it was rolled back, and a row stored under an exact
 * number moves the counter past it. The table has no behaviour beyond insert, max and a row's date, so no model
 * stands in front of it. Every statement runs on the module's connection, in whatever transaction that
 * connection is in.
 */
class Revision extends AbstractDb implements RevisionHistoryInterface
{
    public const TABLE = 'hryvinskyi_cookie_consent_revision';

    public const REVISION = 'revision';
    public const CAUSE = 'cause';
    public const DETAIL = 'detail';
    public const CREATED_AT = 'created_at';

    /**
     * Bind the resource to its table
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(self::TABLE, self::REVISION);
    }

    /**
     * @inheritDoc
     */
    public function highest(): ?int
    {
        $connection = $this->connection();
        $highest = $connection->fetchOne(
            $connection->select()->from($this->getMainTable(), ['highest' => 'MAX(' . self::REVISION . ')'])
        );

        return is_numeric($highest) ? (int) $highest : null;
    }

    /**
     * @inheritDoc
     */
    public function writeOnce(int $revision, RevisionCause $cause, string $detail): void
    {
        $this->connection()->insertOnDuplicate(
            $this->getMainTable(),
            [self::REVISION => $revision, self::CAUSE => $cause->value, self::DETAIL => $detail],
            [self::REVISION]
        );
    }

    /**
     * @inheritDoc
     *
     * A plain insert keyed by the number: the duplicate key error a second claim gets is the answer, not a failure.
     * An explicit number moves the table's identity counter past it, so a later append is given a higher one.
     */
    public function claim(int $revision, RevisionCause $cause, string $detail): bool
    {
        try {
            $this->connection()->insert(
                $this->getMainTable(),
                [self::REVISION => $revision, self::CAUSE => $cause->value, self::DETAIL => $detail]
            );
        } catch (DuplicateException) {
            return false;
        }

        return true;
    }

    /**
     * @inheritDoc
     *
     * Read as unix seconds, so the answer does not depend on the connection's time zone.
     */
    public function raisedAt(int $revision): ?int
    {
        $connection = $this->connection();
        $raisedAt = $connection->fetchOne(
            $connection->select()
                ->from($this->getMainTable(), ['raised_at' => 'UNIX_TIMESTAMP(' . self::CREATED_AT . ')'])
                ->where(self::REVISION . ' = ?', $revision)
        );

        return is_numeric($raisedAt) ? (int) $raisedAt : null;
    }

    /**
     * @inheritDoc
     */
    public function append(RevisionCause $cause, string $detail): int
    {
        $connection = $this->connection();
        if (!$connection instanceof \Zend_Db_Adapter_Abstract) {
            throw new \LogicException('The cookie consent revision table is on a connection that hands out no id.');
        }
        $table = $this->getMainTable();
        $connection->insert($table, [self::CAUSE => $cause->value, self::DETAIL => $detail]);

        return (int) $connection->lastInsertId($table);
    }

    /**
     * @inheritDoc
     */
    public function remove(int $revision): void
    {
        $this->connection()->delete($this->getMainTable(), [self::REVISION . ' = ?' => $revision]);
    }

    /**
     * The connection the revision table lives on
     *
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return $this->getConnection()
            ?: throw new \LogicException('The cookie consent revision table has no database connection.');
    }
}
