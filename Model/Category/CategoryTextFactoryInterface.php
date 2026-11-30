<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

use Hryvinskyi\CookieConsent\Api\Data\CategoryTextInterface;

/**
 * Creates the text values a category holds
 */
interface CategoryTextFactoryInterface
{
    /**
     * A text for one store view, or the default text for store 0
     *
     * @param int $storeId
     * @param string $name
     * @param string $description
     * @return CategoryTextInterface
     */
    public function create(int $storeId, string $name, string $description): CategoryTextInterface;
}
