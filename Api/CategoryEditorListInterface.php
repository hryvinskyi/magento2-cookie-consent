<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\CategoryEditorRowInterface;

/**
 * Every category as the declaration editor lists it for one store view
 *
 * The list is read in a fixed number of queries whatever the number of categories: the categories with their texts,
 * one grouped count of the trackers and one of the blocking rules per category, and nothing per row. The phrases a
 * store view's wording depends on are translated in one pass for that store view.
 *
 * @api
 */
interface CategoryEditorListInterface
{
    /**
     * Every category, active or not, by sort order then code
     *
     * @param int $storeId a store view, or 0 for the default texts
     * @return list<CategoryEditorRowInterface>
     * @throws \RuntimeException the store view's storefront could not be entered to translate its phrases
     */
    public function forStore(int $storeId): array;
}
