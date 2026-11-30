<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Banner\Preview;

/**
 * What settings inherit at a scope of the configuration page: what a field shows once its "Use …" box is ticked
 */
interface InheritedValuesInterface
{
    /**
     * At a store view, the values of its website; at a website, the default values; at the default scope, none
     *
     * A store view outweighs a website when both are given. A setting with no value inherits an empty one.
     *
     * @param int $websiteId the website the page is scoped to, 0 for none
     * @param int $storeId the store view the page is scoped to, 0 for none
     * @param list<string> $paths
     * @return array<string,string> each path to the value it inherits
     */
    public function at(int $websiteId, int $storeId, array $paths): array;
}
