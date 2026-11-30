<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;

/**
 * Creates a merchant's own category
 *
 * The only way to make a new category: it is never essential and has no phrases, so it is worded by the default
 * text given here. The essential category and the ones shipped with it exist by installation alone. Nothing is
 * checked until the category is saved through the repository.
 *
 * @api
 */
interface CategoryFactoryInterface
{
    /**
     * A new, unsaved, non-essential category with this default text
     *
     * @param string $code in the category-code grammar
     * @param string $name the default text's name
     * @param string $description the default text's description
     * @param int $sortOrder
     * @param bool $active
     * @return CategoryInterface
     */
    public function create(
        string $code,
        string $name,
        string $description,
        int $sortOrder = 0,
        bool $active = true
    ): CategoryInterface;
}
