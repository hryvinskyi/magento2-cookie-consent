<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\Cache\MemoInterface;
use Hryvinskyi\CookieConsent\Model\Config\DeclarationSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Store\StoreFactsInterface;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;

/**
 * Names the store from the declaration settings and the store's own names, once per store view until forgotten
 *
 * The default scope (0) has no storefront of its own: it goes by the name of the store view the default storefront
 * opens on, never by the admin store's.
 */
class StoreProvider implements StoreProviderInterface, MemoInterface, ResetAfterRequestInterface
{
    private const DEFAULT_SCOPE = 0;

    /**
     * The name of each store view asked for so far
     *
     * @var array<int, string>
     */
    private array $names = [];

    /**
     * @param DeclarationSettingsInterface $settings
     * @param StoreFactsInterface $storeFacts
     * @param StorefrontStoresInterface $stores
     */
    public function __construct(
        private readonly DeclarationSettingsInterface $settings,
        private readonly StoreFactsInterface $storeFacts,
        private readonly StorefrontStoresInterface $stores
    ) {
    }

    /**
     * @inheritDoc
     */
    public function name(int $storeId): string
    {
        if (isset($this->names[$storeId])) {
            return $this->names[$storeId];
        }
        $viewId = $storeId === self::DEFAULT_SCOPE ? $this->stores->defaultId() : $storeId;

        return $this->names[$storeId] = $viewId === null ? '' : trim(
            $this->settings->storeProvider($viewId)
                ?? $this->storeFacts->storeName($viewId)
                ?? $this->storeFacts->viewName($viewId)
                ?? ''
        );
    }

    /**
     * @inheritDoc
     */
    public function shown(string $provider, int $storeId): string
    {
        return $provider === TrackerInterface::PROVIDER_STORE ? $this->name($storeId) : $provider;
    }

    /**
     * @inheritDoc
     */
    public function stored(string $provider, int $storeId): string
    {
        return $provider !== '' && $provider === $this->name($storeId) ? TrackerInterface::PROVIDER_STORE : $provider;
    }

    /**
     * @inheritDoc
     */
    public function forget(): void
    {
        $this->names = [];
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->forget();
    }
}
