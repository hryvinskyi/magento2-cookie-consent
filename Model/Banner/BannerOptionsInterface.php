<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Banner;

/**
 * The flat options every storefront UI module of a store view receives: the banner's look, placement and wording
 *
 * The keys are fixed; the banner, the settings page's preview and any theme's own banner module read exactly these.
 * A function of the store view alone — nothing about a visitor — so it is safe in a cached page.
 */
interface BannerOptionsInterface
{
    /**
     * The options of a store view, in a fixed key order
     *
     * `look`, `layout`, `barPosition`, `corner`, `scheme`, `corners`, `buttons` and `trigger` are the values of
     * their settings' cases; `accent` is `#rrggbb`; `backgroundColour`, `textColour` and `buttonTextColour` are the
     * store's own colours, each `#rrggbb` or empty when the look's colour applies; `zIndex` is a whole number from 0
     * to 2 147 483 647; `privacyUrl` is absolute or empty; `textTitle`, `textMessage`, `textAccept`, `textReject`,
     * `textChoose`, `textLink`, `textRenewalTitle`, `textRenewalMessage`, `textSignalNotice` and `textSaved` are
     * resolved and never empty.
     *
     * @param int $storeId
     * @return array<string, string|int|bool>
     * @throws \RuntimeException a built-in phrase was needed and the store view's language could not be entered
     */
    public function forStore(int $storeId): array;
}
