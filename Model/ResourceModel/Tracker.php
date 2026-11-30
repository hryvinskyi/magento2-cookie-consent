<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredTrackerRowsInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\Tracker as TrackerModel;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerCategoryRowsInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerCountsInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Stores trackers, one row each, and their texts in the text table
 *
 * A save writes the row and replaces the tracker's texts inside the one transaction the save runs in, so a tracker
 * is never stored with the texts of another state. The timestamps are the database's own. The pattern column
 * compares byte by byte, so patterns that differ only in case are two patterns, as they are to the matcher.
 */
class Tracker extends AbstractDb implements
    DeclaredTrackerRowsInterface,
    TrackerCategoryRowsInterface,
    TrackerCountsInterface
{
    public const TABLE = 'hryvinskyi_cookie_consent_tracker';
    public const TEXT_TABLE = 'hryvinskyi_cookie_consent_tracker_text';

    private const TEXT_TRACKER_ID = 'tracker_id';
    private const TEXT_STORE_ID = 'store_id';
    private const TEXT_PURPOSE = 'purpose';
    private const TEXT_RETENTION = 'retention';

    /**
     * Bind the resource to its table
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(self::TABLE, TrackerModel::ID);
    }

    /**
     * Whether a tracker of the storage kind, other than the one with this id, has exactly this pattern
     *
     * @param StorageKind $kind
     * @param string $pattern
     * @param int|null $exceptId null to ask about every tracker
     * @return bool
     */
    public function isPatternTaken(StorageKind $kind, string $pattern, ?int $exceptId): bool
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from($this->getMainTable(), [TrackerModel::ID])
            ->where(TrackerModel::STORAGE_KIND . ' = ?', $kind->value)
            ->where(TrackerModel::PATTERN . ' = ?', $pattern)
            ->limit(1);
        if ($exceptId !== null) {
            $select->where(TrackerModel::ID . ' <> ?', $exceptId);
        }

        return (bool) $connection->fetchOne($select);
    }

    /**
     * @inheritDoc
     */
    public function namesCategory(string $categoryCode): bool
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from($this->getMainTable(), [TrackerModel::ID])
            ->where(TrackerModel::CATEGORY_CODE . ' = ?', $categoryCode)
            ->limit(1);

        return (bool) $connection->fetchOne($select);
    }

    /**
     * @inheritDoc
     */
    public function countByCategory(): array
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from($this->getMainTable(), [TrackerModel::CATEGORY_CODE, 'trackers' => 'COUNT(*)'])
            ->group(TrackerModel::CATEGORY_CODE);

        $counts = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $code = $this->stringOf($row[TrackerModel::CATEGORY_CODE] ?? null);
            $counts[$code] = $this->intOf($row['trackers'] ?? null);
        }

        return $counts;
    }

    /**
     * @inheritDoc
     */
    public function declared(): array
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from(
                $this->getMainTable(),
                [
                    TrackerModel::PATTERN,
                    TrackerModel::STORAGE_KIND,
                    TrackerModel::CATEGORY_CODE,
                    TrackerModel::IS_REQUIRED,
                ]
            )
            ->order(TrackerModel::ID);

        $rows = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rows[] = [
                'pattern' => $this->stringOf($row[TrackerModel::PATTERN] ?? null),
                'storage_kind' => $this->stringOf($row[TrackerModel::STORAGE_KIND] ?? null),
                'category_code' => $this->stringOf($row[TrackerModel::CATEGORY_CODE] ?? null),
                'is_required' => (bool) $this->intOf($row[TrackerModel::IS_REQUIRED] ?? null),
            ];
        }

        return $rows;
    }

    /**
     * The texts of these trackers, in one query, ordered by tracker and store
     *
     * @param list<int> $trackerIds
     * @return list<array{tracker_id: int, store_id: int, purpose: string, retention: string}>
     */
    public function loadTexts(array $trackerIds): array
    {
        if ($trackerIds === []) {
            return [];
        }

        $connection = $this->connection();
        $select = $connection->select()
            ->from(
                $this->getTable(self::TEXT_TABLE),
                [self::TEXT_TRACKER_ID, self::TEXT_STORE_ID, self::TEXT_PURPOSE, self::TEXT_RETENTION]
            )
            ->where(self::TEXT_TRACKER_ID . ' IN (?)', $trackerIds)
            ->order([self::TEXT_TRACKER_ID, self::TEXT_STORE_ID]);

        $texts = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $texts[] = [
                'tracker_id' => $this->intOf($row[self::TEXT_TRACKER_ID] ?? null),
                'store_id' => $this->intOf($row[self::TEXT_STORE_ID] ?? null),
                'purpose' => $this->stringOf($row[self::TEXT_PURPOSE] ?? null),
                'retention' => $this->stringOf($row[self::TEXT_RETENTION] ?? null),
            ];
        }

        return $texts;
    }

    /**
     * Leave the timestamps to the database, and the source as the insert wrote it
     *
     * The source tells how the tracker reached the declaration; an update of a stored tracker never rewrites it.
     *
     * @param AbstractModel $object
     * @return $this
     */
    protected function _beforeSave(AbstractModel $object)
    {
        $object->unsetData(TrackerModel::CREATED_AT);
        $object->unsetData('updated_at');
        if (!$object->isObjectNew()) {
            $object->unsetData(TrackerModel::SOURCE);
        }

        return parent::_beforeSave($object);
    }

    /**
     * Replace the tracker's stored texts with the ones it holds, in the save's transaction
     *
     * @param AbstractModel $object
     * @return $this
     */
    protected function _afterSave(AbstractModel $object)
    {
        $trackerId = $object instanceof TrackerInterface ? $object->getId() : null;
        if ($object instanceof TrackerInterface && $trackerId !== null) {
            $this->replaceTexts($trackerId, $object);
        }

        return parent::_afterSave($object);
    }

    /**
     * Delete the tracker's text rows and insert the ones it holds
     *
     * @param int $trackerId
     * @param TrackerInterface $tracker
     * @return void
     */
    private function replaceTexts(int $trackerId, TrackerInterface $tracker): void
    {
        $connection = $this->connection();
        $table = $this->getTable(self::TEXT_TABLE);
        $connection->delete($table, [self::TEXT_TRACKER_ID . ' = ?' => $trackerId]);

        $rows = [];
        foreach ($tracker->getTexts() as $text) {
            if ($text->getPurpose() === '' && $text->getRetention() === '') {
                continue;
            }
            $rows[] = [
                self::TEXT_TRACKER_ID => $trackerId,
                self::TEXT_STORE_ID => $text->getStoreId(),
                self::TEXT_PURPOSE => $text->getPurpose() === '' ? null : $text->getPurpose(),
                self::TEXT_RETENTION => $text->getRetention(),
            ];
        }
        if ($rows !== []) {
            $connection->insertMultiple($table, $rows);
        }
    }

    /**
     * The connection the tracker tables live on
     *
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return $this->getConnection()
            ?: throw new \LogicException('The cookie consent tracker tables have no database connection.');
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
