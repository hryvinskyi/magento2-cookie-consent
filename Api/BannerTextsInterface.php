<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\BannerTextsInterface as BannerTextsData;

/**
 * The wording a store view's banner shows, as a visitor of that store view reads it
 *
 * Each text is the value saved for the store view (inherited from its website or the default scope as the
 * configuration inherits) and, where that is empty or only whitespace, the module's built-in phrase in the store
 * view's language. Whoever asks — a storefront request, the admin, a cron run, a request of another store — gets
 * the store view's own language.
 *
 * @api
 */
interface BannerTextsInterface
{
    /**
     * The resolved wording of the store view's banner, built from the uncached configuration
     *
     * @param int $storeId
     * @return BannerTextsData
     * @throws \RuntimeException a built-in phrase was needed and the store view's language could not be entered
     */
    public function forStore(int $storeId): BannerTextsData;
}
