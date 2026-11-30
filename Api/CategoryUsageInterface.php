<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * Something that refers to categories by code and so keeps a category from being deleted
 *
 * An item of the category usage pool: each kind of thing that refers to a category contributes one, in the
 * global di.xml (the `usages` argument of the category rules), and a category any item reports as used is not
 * deleted.
 *
 * @api
 */
interface CategoryUsageInterface
{
    /**
     * Whether anything this item knows about refers to the category
     *
     * @param string $categoryCode
     * @return bool
     */
    public function isUsed(string $categoryCode): bool;
}
