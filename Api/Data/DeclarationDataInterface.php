<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * A store's cookie declaration: its active categories in display order, each with its trackers
 *
 * Immutable. Every active category is listed, also one without any tracker; a tracker of an inactive or unknown
 * category is in none. No two categories share a code.
 *
 * @api
 */
interface DeclarationDataInterface
{
    /**
     * The active categories in display order
     *
     * @return list<DeclarationCategoryInterface>
     */
    public function getCategories(): array;
}
