<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin;

/**
 * The storefront store views as the consent admin pages show them: to pick one, and to open the storefront
 *
 * @phpstan-type StoreView array{id: int, name: string, website: string, locale: string}
 */
interface StoreViewsInterface
{
    /**
     * Every storefront store view, by website and then by the store views' own order; the admin store is not one
     *
     * @return list<StoreView>
     */
    public function all(): array;

    /**
     * The home page of the default store view, as a page of the current request links to it; empty when there is none
     *
     * @return string
     */
    public function defaultHome(): string;
}
