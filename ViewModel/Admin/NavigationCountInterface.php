<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\ViewModel\Admin;

/**
 * How many things wait on one page of the consent admin, shown beside its tab in the module navigation
 *
 * A module adds a count to a tab by naming a class of this interface as the `count` of that tab's item in the
 * `items` array argument of {@see ModuleNavigation} (adminhtml `di.xml`). The count is read on every consent admin
 * page the admin opens, so it is one cheap read. Nothing is shown beside the label while it is 0.
 *
 * @api
 */
interface NavigationCountInterface
{
    /**
     * The number of things waiting; 0 for none
     *
     * @return int
     */
    public function count(): int;
}
