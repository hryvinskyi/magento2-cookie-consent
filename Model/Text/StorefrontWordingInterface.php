<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text;

/**
 * Renders output whose translated phrases read the way a store's storefront words them, whoever asks
 *
 * For the admin to show markup a store's visitors see, such as the consent templates in a preview, in that store's
 * language while the admin itself stays in the admin user's.
 */
interface StorefrontWordingInterface
{
    /**
     * Run the rendering so that every phrase it translates reads as on the store's storefront
     *
     * The admin store (0) has no storefront: the rendering then runs as it is, in the language of the current request.
     *
     * @param int $storeId
     * @param callable():string $render renders the output; it may be run more than once and must not change state
     * @return string
     * @throws StoreEnvironmentException the store's storefront environment could not be entered
     */
    public function render(int $storeId, callable $render): string;
}
