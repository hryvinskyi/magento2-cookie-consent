<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Banner;

/**
 * The address the banner's privacy policy link leads to on a store view's storefront
 */
interface PrivacyPageInterface
{
    /**
     * The absolute storefront address of the content page the store view's settings name, in that store view
     *
     * The same whoever asks and from whichever area: it depends on the store view alone. Empty when no page is
     * named, or the page named does not exist, is switched off, or is not shown in that store view.
     *
     * @param int $storeId
     * @return string
     */
    public function url(int $storeId): string;
}
