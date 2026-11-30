<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Cookie;

/**
 * The one spelling of the consent cookie, for whatever writes it: the server and the storefront script
 *
 * A difference in any attribute between two writers leaves the browser with two cookies of one name.
 */
interface CookieAttributesInterface
{
    /**
     * The cookie's attributes on a store
     *
     * @param int $storeId
     * @return CookieAttributes
     */
    public function forStore(int $storeId): CookieAttributes;
}
