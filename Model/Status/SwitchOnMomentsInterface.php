<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status;

/**
 * When the banner was switched on: per configuration scope, and the first time ever
 *
 * The banner's switch is a setting of the default scope, of each website and of each store view. A moment is kept
 * for the scope a save switched on, and forgotten when a save switches that scope off; a store view that does not
 * hold its own moment reads its website's, and a website that does not hold one reads the default scope's. The first
 * moment ever is kept for good: switching off does not forget it. Any other scope keeps no moment.
 */
interface SwitchOnMomentsInterface
{
    /** The configuration scope of the whole installation */
    public const SCOPE_DEFAULT = 'default';

    /** The configuration scope of one website */
    public const SCOPE_WEBSITES = 'websites';

    /** The configuration scope of one store view */
    public const SCOPE_STORES = 'stores';

    /**
     * Remember that a save switched the banner on in the scope at the moment given
     *
     * @param string $scope
     * @param int $scopeId 0 for the default scope
     * @param int $at unix seconds
     * @return void
     */
    public function switchedOn(string $scope, int $scopeId, int $at): void;

    /**
     * Forget the moment of the scope, since a save switched the banner off there
     *
     * @param string $scope
     * @param int $scopeId 0 for the default scope
     * @return void
     */
    public function switchedOff(string $scope, int $scopeId): void;

    /**
     * When the banner went on for the store view
     *
     * Its own moment, else its website's, else the default scope's; null when none is kept.
     *
     * @param int $storeId
     * @param int $websiteId the store view's website
     * @return int|null
     */
    public function forStore(int $storeId, int $websiteId): ?int;

    /**
     * When the banner was first switched on anywhere; null when it never was through a save
     *
     * @return int|null
     */
    public function firstSwitchedOn(): ?int;
}
