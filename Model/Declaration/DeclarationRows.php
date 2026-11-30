<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Declaration;

use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker as TrackerResource;
use Hryvinskyi\CookieConsent\Model\Tracker\Tracker;
use Magento\Framework\App\ResourceConnection;

/**
 * Reads the tracker table with the store's text and the default text joined in, as one select
 *
 * Only the columns a declaration shows are read; the tracker aggregate is not built, so a store with thousands of
 * trackers costs one query and one array per tracker.
 */
class DeclarationRows implements DeclarationRowsInterface
{
    private const DEFAULT_STORE_ID = 0;

    private const TRACKER = 'tracker';
    private const STORE_TEXT = 'store_text';
    private const DEFAULT_TEXT = 'default_text';

    private const TEXT_TRACKER_ID = 'tracker_id';
    private const TEXT_STORE_ID = 'store_id';
    private const TEXT_PURPOSE = 'purpose';
    private const TEXT_RETENTION = 'retention';

    private const TRACKER_COLUMNS = [
        'pattern' => Tracker::PATTERN,
        'storage_kind' => Tracker::STORAGE_KIND,
        'category_code' => Tracker::CATEGORY_CODE,
        'provider' => Tracker::PROVIDER,
        'provider_url' => Tracker::PROVIDER_URL,
        'purpose_phrase' => Tracker::PURPOSE_PHRASE,
        'retention_phrase' => Tracker::RETENTION_PHRASE,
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
        $textTable = $this->resource->getTableName(TrackerResource::TEXT_TABLE);
        $select = $connection->select()
            ->from([self::TRACKER => $this->resource->getTableName(TrackerResource::TABLE)], self::TRACKER_COLUMNS)
            ->joinLeft(
                [self::STORE_TEXT => $textTable],
                $this->textJoin(self::STORE_TEXT, $connection->quoteInto('?', $storeId)),
                ['store_purpose' => self::TEXT_PURPOSE, 'store_retention' => self::TEXT_RETENTION]
            )
            ->joinLeft(
                [self::DEFAULT_TEXT => $textTable],
                $this->textJoin(self::DEFAULT_TEXT, (string) self::DEFAULT_STORE_ID),
                ['default_purpose' => self::TEXT_PURPOSE, 'default_retention' => self::TEXT_RETENTION]
            )
            ->order(self::TRACKER . '.' . Tracker::ID);

        $rows = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rows[] = [
                'pattern' => $this->text($row, 'pattern'),
                'storage_kind' => $this->text($row, 'storage_kind'),
                'category_code' => $this->text($row, 'category_code'),
                'provider' => $this->text($row, 'provider'),
                'provider_url' => $this->text($row, 'provider_url'),
                'purpose_phrase' => $this->text($row, 'purpose_phrase'),
                'retention_phrase' => $this->text($row, 'retention_phrase'),
                'store_purpose' => $this->text($row, 'store_purpose'),
                'store_retention' => $this->text($row, 'store_retention'),
                'default_purpose' => $this->text($row, 'default_purpose'),
                'default_retention' => $this->text($row, 'default_retention'),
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
        return $alias . '.' . self::TEXT_TRACKER_ID . ' = ' . self::TRACKER . '.' . Tracker::ID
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
}
