<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;

/**
 * The declared trackers whose pattern starts with a given text, read for an advisor's examples
 */
interface SimilarTrackerRowsInterface
{
    /**
     * Every declared tracker of the storage kind whose pattern starts with the prefix, byte by byte, without texts
     *
     * One query over the tracker table's index on storage kind and pattern.
     *
     * @param StorageKind $kind
     * @param string $prefix one or more printable ASCII characters
     * @return list<TrackerInterface> by pattern
     */
    public function startingWith(StorageKind $kind, string $prefix): array;
}
