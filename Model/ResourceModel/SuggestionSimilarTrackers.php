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
use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker\CollectionFactory;
use Hryvinskyi\CookieConsent\Model\Suggestion\SimilarTrackerRowsInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\Tracker;

/**
 * Reads the trackers whose pattern starts with a prefix as a range of the binary pattern column
 *
 * Every character of a pattern lies from `!` to `~`, so a pattern starts with the prefix exactly when it sorts from
 * the prefix up to, and not including, the prefix followed by the byte after `~`. The range keeps every character
 * of the prefix literal — `_` and `%` included, which a LIKE would read as wildcards — and lets the unique index on
 * storage kind and pattern answer it.
 */
class SuggestionSimilarTrackers implements SimilarTrackerRowsInterface
{
    /**
     * The byte that sorts after every character a pattern may hold
     */
    private const AFTER_ALPHABET = "\x7F";

    /**
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(private readonly CollectionFactory $collectionFactory)
    {
    }

    /**
     * @inheritDoc
     */
    public function startingWith(StorageKind $kind, string $prefix): array
    {
        if ($prefix === '' || preg_match('/^[!-~]+$/', $prefix) !== 1) {
            return [];
        }
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter(Tracker::STORAGE_KIND, $kind->value);
        $collection->addFieldToFilter(Tracker::PATTERN, ['gteq' => $prefix]);
        $collection->addFieldToFilter(Tracker::PATTERN, ['lt' => $prefix . self::AFTER_ALPHABET]);
        $collection->setOrder(Tracker::PATTERN, 'ASC');

        $trackers = [];
        foreach ($collection->getItems() as $item) {
            if ($item instanceof TrackerInterface) {
                $trackers[] = $item;
            }
        }

        return $trackers;
    }
}
