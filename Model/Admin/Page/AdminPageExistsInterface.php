<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Page;

/**
 * Whether an admin route leads to a page that is there: some module of the route's front name has its action
 *
 * A link to a page of this module that is not installed yet, or was removed, is left out rather than drawn as a
 * button that only leads to the admin's "page not found".
 */
interface AdminPageExistsInterface
{
    /**
     * Whether the admin route has an action
     *
     * @param string $route `route_id/controller/action`, with the route id, never the front name; a missing
     *     controller or action is `index`
     * @return bool
     */
    public function exists(string $route): bool;
}
