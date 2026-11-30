<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\TrackerEditorRowInterface;

/**
 * Every declared tracker as the declaration editor lists it for one store view
 *
 * The list is read in a fixed number of queries whatever the number of trackers: the trackers with the default
 * and the store view's texts, the changes since the revision, and nothing per row.
 *
 * @api
 */
interface TrackerEditorListInterface
{
    /**
     * Every tracker, in category order (the categories' sort order, then their code) and then by pattern
     *
     * @param int $storeId a store view, or 0 for the default texts
     * @return list<TrackerEditorRowInterface>
     */
    public function forStore(int $storeId): array;
}
