<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Banner;

/**
 * What each banner text shows while its setting is empty: the built-in phrase in a store view's language
 */
interface DefaultBannerTextsInterface
{
    /**
     * The built-in wording of every banner text, by the text's option key (`textTitle`, `textMessage`, …)
     *
     * The admin store (0) has no storefront: its wording is in the language of the current request.
     *
     * @param int $storeId
     * @return array<string,string>
     * @throws \RuntimeException the store view's language could not be entered
     */
    public function forStore(int $storeId): array;
}
