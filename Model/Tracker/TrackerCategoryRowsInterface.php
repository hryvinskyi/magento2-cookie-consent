<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

/**
 * Which categories the tracker table names
 */
interface TrackerCategoryRowsInterface
{
    /**
     * Whether any stored tracker names the category, in one indexed query
     *
     * @param string $categoryCode
     * @return bool
     */
    public function namesCategory(string $categoryCode): bool;
}
