<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Declaration;

/**
 * The store as the provider of the trackers it sets itself
 *
 * A tracker the store sets keeps TrackerInterface::PROVIDER_STORE as its provider, and the store's name stands in for
 * it wherever a person reads it: the name the declaration settings give the store view, else the name the store goes
 * by on the store view, else the store view's own name. The default scope (0) goes by the name of the store view the
 * default storefront opens on.
 */
interface StoreProviderInterface
{
    /**
     * The name the store goes by as a provider on the store view; empty when the store view has no name at all
     *
     * @param int $storeId
     * @return string
     */
    public function name(int $storeId): string;

    /**
     * The provider as a person reads it on the store view: the store's name for the store, any other name as it is
     *
     * @param string $provider
     * @param int $storeId
     * @return string
     */
    public function shown(string $provider, int $storeId): string;

    /**
     * The provider as it is stored: the store for the store's own name on the store view, any other name as it is
     *
     * @param string $provider a trimmed name
     * @param int $storeId
     * @return string
     */
    public function stored(string $provider, int $storeId): string;
}
