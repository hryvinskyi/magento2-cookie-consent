<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Model\Category\Category as CategoryModel;
use Hryvinskyi\CookieConsent\Model\Tracker\Tracker as TrackerModel;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerEditorRowsInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

/**
 * Reads the trackers, their category's order and their default and store view's texts in one joined query
 *
 * The creation time is read in seconds since the epoch, so the session's time zone never shifts it.
 */
class TrackerEditorRows implements TrackerEditorRowsInterface
{
    private const DEFAULT_STORE_ID = 0;

    private const TRACKER = 'tracker';
    private const CATEGORY = 'category';
    private const DEFAULT_TEXT = 'default_text';
    private const STORE_TEXT = 'store_text';

    private const TEXT_TRACKER_ID = 'tracker_id';
    private const TEXT_STORE_ID = 'store_id';
    private const TEXT_PURPOSE = 'purpose';
    private const TEXT_RETENTION = 'retention';

    private const TRACKER_COLUMNS = [
        'tracker_id' => TrackerModel::ID,
        'pattern' => TrackerModel::PATTERN,
        'storage_kind' => TrackerModel::STORAGE_KIND,
        'category_code' => TrackerModel::CATEGORY_CODE,
        'provider' => TrackerModel::PROVIDER,
        'provider_url' => TrackerModel::PROVIDER_URL,
        'is_required' => TrackerModel::IS_REQUIRED,
        'origin' => TrackerModel::ORIGIN,
        'confidence' => TrackerModel::CONFIDENCE,
        'is_reviewed' => TrackerModel::IS_REVIEWED,
        'source' => TrackerModel::SOURCE,
        'purpose_phrase' => TrackerModel::PURPOSE_PHRASE,
        'retention_phrase' => TrackerModel::RETENTION_PHRASE,
    ];

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): array
    {
        $connection = $this->resource->getConnection();
        $textTable = $this->resource->getTableName(Tracker::TEXT_TABLE);
        $columns = self::TRACKER_COLUMNS;
        $columns['created_at'] = 'UNIX_TIMESTAMP(' . self::TRACKER . '.' . TrackerModel::CREATED_AT . ')';

        $select = $connection->select()
            ->from([self::TRACKER => $this->resource->getTableName(Tracker::TABLE)], $columns)
            ->joinLeft(
                [self::CATEGORY => $this->resource->getTableName(Category::TABLE)],
                self::CATEGORY . '.' . CategoryModel::CODE . ' = ' . self::TRACKER . '.' . TrackerModel::CATEGORY_CODE,
                []
            )
            ->joinLeft(
                [self::DEFAULT_TEXT => $textTable],
                $this->textJoin(self::DEFAULT_TEXT, (string) self::DEFAULT_STORE_ID),
                [
                    'default_store_id' => self::TEXT_STORE_ID,
                    'default_purpose' => self::TEXT_PURPOSE,
                    'default_retention' => self::TEXT_RETENTION,
                ]
            );
        if ($storeId !== self::DEFAULT_STORE_ID) {
            $select->joinLeft(
                [self::STORE_TEXT => $textTable],
                $this->textJoin(self::STORE_TEXT, $connection->quoteInto('?', $storeId)),
                [
                    'store_store_id' => self::TEXT_STORE_ID,
                    'store_purpose' => self::TEXT_PURPOSE,
                    'store_retention' => self::TEXT_RETENTION,
                ]
            );
        }
        $select->order([
            self::CATEGORY . '.' . CategoryModel::SORT_ORDER . ' ' . Select::SQL_ASC,
            self::CATEGORY . '.' . CategoryModel::CODE . ' ' . Select::SQL_ASC,
            self::TRACKER . '.' . TrackerModel::PATTERN . ' ' . Select::SQL_ASC,
            self::TRACKER . '.' . TrackerModel::ID . ' ' . Select::SQL_ASC,
        ]);

        $rows = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $confidence = $row['confidence'] ?? null;
            $rows[] = [
                'tracker_id' => $this->int($row, 'tracker_id'),
                'pattern' => $this->text($row, 'pattern'),
                'storage_kind' => $this->text($row, 'storage_kind'),
                'category_code' => $this->text($row, 'category_code'),
                'provider' => $this->text($row, 'provider'),
                'provider_url' => $this->text($row, 'provider_url'),
                'is_required' => (bool) $this->int($row, 'is_required'),
                'origin' => $this->text($row, 'origin'),
                'confidence' => is_numeric($confidence) ? (float) $confidence : null,
                'is_reviewed' => (bool) $this->int($row, 'is_reviewed'),
                'source' => $this->text($row, 'source'),
                'created_at' => $this->int($row, 'created_at'),
                'purpose_phrase' => $this->text($row, 'purpose_phrase'),
                'retention_phrase' => $this->text($row, 'retention_phrase'),
                'has_default_text' => ($row['default_store_id'] ?? null) !== null,
                'default_purpose' => $this->text($row, 'default_purpose'),
                'default_retention' => $this->text($row, 'default_retention'),
                'has_store_text' => ($row['store_store_id'] ?? null) !== null,
                'store_purpose' => $this->text($row, 'store_purpose'),
                'store_retention' => $this->text($row, 'store_retention'),
            ];
        }

        return $rows;
    }

    /**
     * The condition that joins a tracker's text of one store, the store already quoted
     *
     * @param string $alias
     * @param string $quotedStoreId
     * @return string
     */
    private function textJoin(string $alias, string $quotedStoreId): string
    {
        return $alias . '.' . self::TEXT_TRACKER_ID . ' = ' . self::TRACKER . '.' . TrackerModel::ID
            . ' AND ' . $alias . '.' . self::TEXT_STORE_ID . ' = ' . $quotedStoreId;
    }

    /**
     * A column of a row as text; a null or missing column reads as empty
     *
     * @param array<mixed> $row
     * @param string $key
     * @return string
     */
    private function text(array $row, string $key): string
    {
        $value = $row[$key] ?? null;

        return is_string($value) ? $value : '';
    }

    /**
     * A numeric column of a row as an integer; anything else reads as 0
     *
     * @param array<mixed> $row
     * @param string $key
     * @return int
     */
    private function int(array $row, string $key): int
    {
        $value = $row[$key] ?? null;

        return is_numeric($value) ? (int) $value : 0;
    }
}
