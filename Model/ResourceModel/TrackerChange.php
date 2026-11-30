<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Model\Tracker\ChangeJournalRowsInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * The tracker change journal: one row per change, written on the tracker tables' connection
 *
 * The time of a change is the database's own and is read back in seconds since the epoch, so the session's time
 * zone never shifts it.
 */
class TrackerChange extends AbstractDb implements ChangeJournalRowsInterface
{
    public const TABLE = 'hryvinskyi_cookie_consent_tracker_change';

    public const ID = 'change_id';
    public const TRACKER_ID = 'tracker_id';
    public const STORAGE_KIND = 'storage_kind';
    public const PATTERN = 'pattern';
    public const CHANGE_KIND = 'change_kind';
    public const REVISION = 'revision';
    public const CHANGED_AT = 'changed_at';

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
    public function append(
        ?int $trackerId,
        StorageKind $kind,
        string $pattern,
        TrackerChangeKind $change,
        int $revision
    ): void {
        $this->connection()->insert(
            $this->getMainTable(),
            [
                self::TRACKER_ID => $trackerId,
                self::STORAGE_KIND => $kind->value,
                self::PATTERN => $pattern,
                self::CHANGE_KIND => $change->value,
                self::REVISION => $revision,
            ]
        );
    }

    /**
     * @inheritDoc
     */
    public function madeUnder(int $revision): array
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from(
                $this->getMainTable(),
                [
                    self::TRACKER_ID,
                    self::STORAGE_KIND,
                    self::PATTERN,
                    self::CHANGE_KIND,
                    self::CHANGED_AT => 'UNIX_TIMESTAMP(' . self::CHANGED_AT . ')',
                ]
            )
            ->where(self::REVISION . ' = ?', $revision)
            ->order(self::ID);

        $rows = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $trackerId = $row[self::TRACKER_ID] ?? null;
            $rows[] = [
                'tracker_id' => is_numeric($trackerId) ? (int) $trackerId : null,
                'storage_kind' => $this->stringOf($row[self::STORAGE_KIND] ?? null),
                'pattern' => $this->stringOf($row[self::PATTERN] ?? null),
                'change' => $this->stringOf($row[self::CHANGE_KIND] ?? null),
                'changed_at' => is_numeric($row[self::CHANGED_AT] ?? null) ? (int) $row[self::CHANGED_AT] : 0,
            ];
        }

        return $rows;
    }

    /**
     * @inheritDoc
     */
    public function pruneBefore(int $revision): int
    {
        return $this->connection()->delete($this->getMainTable(), [self::REVISION . ' < ?' => $revision]);
    }

    /**
     * The connection the journal lives on
     *
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return $this->getConnection()
            ?: throw new \LogicException('The cookie consent tracker change journal has no database connection.');
    }

    /**
     * A text column as a string; null reads as empty
     *
     * @param mixed $value
     * @return string
     */
    private function stringOf(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
