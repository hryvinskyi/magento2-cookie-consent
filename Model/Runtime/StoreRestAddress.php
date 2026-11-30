<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Builds a REST address from the store's own base link address, as the platform gives it for the store, and the
 * store code, as the runtime's other endpoint addresses are built
 */
class StoreRestAddress implements StoreRestAddressInterface
{
    private const REST = 'rest/';

    /**
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(private readonly StoreManagerInterface $storeManager)
    {
    }

    /**
     * @inheritDoc
     */
    public function forRoute(int $storeId, string $route): string
    {
        $store = $this->storeManager->getStore($storeId);
        if (!$store instanceof Store) {
            throw new \LogicException('The store manager answered no store model for store ' . $storeId . '.');
        }

        return rtrim((string) $store->getBaseUrl(UrlInterface::URL_TYPE_LINK), '/') . '/'
            . self::REST . rawurlencode((string) $store->getCode()) . '/' . ltrim($route, '/');
    }
}
