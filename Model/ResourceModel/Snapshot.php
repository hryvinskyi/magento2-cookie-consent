<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotRowsInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Adapter\DuplicateException;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * The snapshot rows in the snapshot table
 *
 * The table has a unique key on store and hash. A row is only ever inserted: an insert that meets the key means the
 * same content was stored meanwhile, which is the outcome asked for, so it is a success and the stored row stays as
 * it is. The store id has no foreign key: a snapshot outlives a deleted store view, as the records that name it do.
 * The table has no behaviour beyond insert and lookup, so no model stands in front of it.
 */
class Snapshot extends AbstractDb implements SnapshotRowsInterface
{
    public const TABLE = 'hryvinskyi_cookie_consent_snapshot';

    public const SNAPSHOT_ID = 'snapshot_id';
    public const STORE_ID = 'store_id';
    public const HASH = 'hash';
    public const REVISION = 'revision';
    public const DOCUMENT = 'document';
    public const CREATED_AT = 'created_at';

    /**
     * Bind the resource to its table
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(self::TABLE, self::SNAPSHOT_ID);
    }

    /**
     * @inheritDoc
     */
    public function has(int $storeId, string $hash): bool
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from($this->getMainTable(), [self::SNAPSHOT_ID])
            ->where(self::STORE_ID . ' = ?', $storeId)
            ->where(self::HASH . ' = ?', $hash)
            ->limit(1);

        return $connection->fetchCol($select) !== [];
    }

    /**
     * @inheritDoc
     */
    public function add(int $storeId, string $hash, int $revision, string $document): void
    {
        try {
            $this->connection()->insert(
                $this->getMainTable(),
                [
                    self::STORE_ID => $storeId,
                    self::HASH => $hash,
                    self::REVISION => $revision,
                    self::DOCUMENT => $document,
                ]
            );
        } catch (DuplicateException) {
            return;
        }
    }

    /**
     * @inheritDoc
     */
    public function find(int $storeId, string $hash): ?array
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from(
                $this->getMainTable(),
                [
                    self::REVISION,
                    self::DOCUMENT,
                    self::CREATED_AT => 'UNIX_TIMESTAMP(' . self::CREATED_AT . ')',
                ]
            )
            ->where(self::STORE_ID . ' = ?', $storeId)
            ->where(self::HASH . ' = ?', $hash)
            ->limit(1);
        $row = $connection->fetchRow($select);
        if (!is_array($row)) {
            return null;
        }

        $revision = $row[self::REVISION] ?? null;
        $document = $row[self::DOCUMENT] ?? null;
        $createdAt = $row[self::CREATED_AT] ?? null;
        if (!is_numeric($revision) || !is_string($document) || !is_numeric($createdAt)) {
            return null;
        }

        return [
            'revision' => (int) $revision,
            'document' => $document,
            'created_at' => (int) $createdAt,
        ];
    }

    /**
     * The connection the snapshot table lives on
     *
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return $this->getConnection()
            ?: throw new \LogicException('The cookie consent snapshot table has no database connection.');
    }
}
