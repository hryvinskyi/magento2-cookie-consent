<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterface;

/**
 * Which module, if any, loads the tags a row of contributed blocking rules covers
 *
 * Only what the consent admin draws and offers depends on it: the rules, the rule sets, the page and the storefront
 * do not.
 */
interface ManagedRowsInterface
{
    /**
     * The first management, in pool order, one of whose hosts one of the addresses covers; null when none does
     *
     * An address covers a host when, read as a script address pattern, it matches `https://<host>/` the way the
     * storefront's rule matching does. An address that is no script address pattern, such as a fragment of an
     * inline script, covers nothing.
     *
     * @param list<string> $addresses the row's address fragments
     * @param int $storeId a storefront store view
     * @return TagManagementInterface|null
     */
    public function managementFor(array $addresses, int $storeId): ?TagManagementInterface;
}
