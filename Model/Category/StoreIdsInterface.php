<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

/**
 * The stores a category text may name
 */
interface StoreIdsInterface
{
    /**
     * The ids of every store, the admin store's 0 included
     *
     * @return list<int>
     */
    public function all(): array;
}
