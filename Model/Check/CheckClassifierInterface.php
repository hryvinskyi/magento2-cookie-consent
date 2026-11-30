<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;

/**
 * Tells what a cookie or storage name a storefront check saw is, for a store
 *
 * The check agent's own keys, which all start with OWN_PREFIX, are its own and never part of a result. A name is
 * necessary when it is one of the module's consent cookies (the configured one, its test variant, the test marker)
 * or when the declared tracker it matches belongs to the store's essential category. A name a tracker of another
 * category matches is optional; a name no tracker matches is optional and not declared.
 */
interface CheckClassifierInterface
{
    /** What every storage key of the check agent starts with */
    public const OWN_PREFIX = 'hryvinskyi-consent-check';

    /**
     * What the name is on the store
     *
     * @param int $storeId
     * @param string $name
     * @param StorageKind $kind
     * @return NameClass
     */
    public function classify(int $storeId, string $name, StorageKind $kind): NameClass;
}
