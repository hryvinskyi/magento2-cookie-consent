<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status;

/**
 * Whether visitors are asked, read per store view: one store view, or for none every storefront store view
 */
interface BannerLivenessInterface
{
    /**
     * Whether the banner is on for the store view, or, for none, for at least one store view
     *
     * @param int|null $storeId
     * @return bool
     * @throws \InvalidArgumentException for a store view that has no storefront
     */
    public function isLive(?int $storeId): bool;

    /**
     * How many of the store views read have the banner on
     *
     * @param int|null $storeId
     * @return int
     * @throws \InvalidArgumentException for a store view that has no storefront
     */
    public function liveStoreViews(?int $storeId): int;

    /**
     * The earliest moment the banner went on among the store views read where it is on
     *
     * Null when it is on nowhere, or no such moment is known.
     *
     * @param int|null $storeId
     * @return int|null unix seconds
     * @throws \InvalidArgumentException for a store view that has no storefront
     */
    public function switchedOnAt(?int $storeId): ?int;
}
