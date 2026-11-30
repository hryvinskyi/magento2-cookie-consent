<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Banner;

/**
 * The markup of the banner's and the trigger's templates as a store's storefront prints them, for an admin preview
 *
 * A preview writes it into its own document, where the storefront's banner and trigger modules find their templates.
 */
interface BannerTemplatesInterface
{
    /**
     * Both templates, rendered by the storefront's own block code, their fixed wording in the store view's language
     *
     * The admin store (0) has no storefront: its markup is worded in the language of the current request.
     *
     * @param int $storeId
     * @return string
     * @throws \RuntimeException the store view's language could not be entered
     */
    public function markup(int $storeId): string;
}
