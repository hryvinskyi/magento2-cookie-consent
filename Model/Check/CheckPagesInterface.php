<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * Pages a storefront check visits, contributed as an item of the check pages pool
 *
 * The module contributes the home page and nothing else, so it names no route of a module it does not depend on; a
 * project adds its own pages, its cart for instance, with an item of its own. The agent adds the first link of the
 * home page's navigation by itself. A run visits at most three pages.
 */
interface CheckPagesInterface
{
    /**
     * The paths of the pages, relative to the store's base address, each starting with `/`
     *
     * @param int $storeId
     * @return list<string>
     */
    public function paths(int $storeId): array;
}
