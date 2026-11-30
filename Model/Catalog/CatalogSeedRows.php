<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker as TrackerResource;
use Hryvinskyi\CookieConsent\Model\Tracker\Tracker;
use Magento\Framework\App\ResourceConnection;

/**
 * Inserts the entries into the tracker table in one statement, keyed by the table's unique storage kind and pattern
 *
 * A row whose storage kind and pattern exist already only has its pattern rewritten with itself, which changes no
 * column, so whatever a merchant made of that tracker stays as it is and inserting again changes nothing. The
 * timestamps are the database's own. Every row is of the known source, as a catalogue entry is. No text row is
 * written: an entry is worded by its phrases, which every store translates, and a default text would shadow every
 * translation.
 */
class CatalogSeedRows implements CatalogSeedRowsInterface
{
    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @inheritDoc
     */
    public function insertMissing(array $entries): void
    {
        if ($entries === []) {
            return;
        }

        $rows = [];
        foreach ($entries as $entry) {
            $rows[] = [
                Tracker::PATTERN => $entry->getPattern(),
                Tracker::STORAGE_KIND => $entry->getStorageKind()->value,
                Tracker::CATEGORY_CODE => $entry->getCategoryCode(),
                Tracker::PROVIDER => $entry->getProvider(),
                Tracker::PROVIDER_URL => $entry->getProviderUrl(),
                Tracker::IS_REQUIRED => (int) $entry->isRequired(),
                Tracker::ORIGIN => TrackerInterface::ORIGIN_CATALOG,
                Tracker::CONFIDENCE => null,
                Tracker::IS_REVIEWED => 1,
                Tracker::PURPOSE_PHRASE => $entry->getPurposePhrase(),
                Tracker::RETENTION_PHRASE => $entry->getRetentionPhrase(),
                Tracker::SOURCE => TrackerInterface::SOURCE_KNOWN,
            ];
        }

        $this->resource->getConnection()->insertOnDuplicate(
            $this->resource->getTableName(TrackerResource::TABLE),
            $rows,
            [Tracker::PATTERN]
        );
    }
}
