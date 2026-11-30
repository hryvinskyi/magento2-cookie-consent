<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterface;

/**
 * A module that loads tags on the storefront itself, such as a tag-management or data-layer module
 *
 * An item of the `sources` argument of Hryvinskyi\CookieConsent\Model\Rule\TagManagementSources, declared in a
 * global di.xml only (an area di.xml that names the argument replaces the whole list instead of adding to it). The
 * contributed blocking rule rows whose addresses cover one of its hosts are then drawn read-only with its label,
 * and the setup wizard offers no switch for them. Managing changes only what the consent admin draws and offers:
 * the rules, the rule sets, the page and the storefront stay as they are. A source that throws is logged and left
 * out; the page is drawn without it. The value comes from TagManagementFactoryInterface.
 *
 * @api
 */
interface TagManagementSourceInterface
{
    /**
     * What the module loads on a storefront store view; null when it loads no tags there
     *
     * @param int $storeId
     * @return TagManagementInterface|null
     */
    public function forStore(int $storeId): ?TagManagementInterface;
}
