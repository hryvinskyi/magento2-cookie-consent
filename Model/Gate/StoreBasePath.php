<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Gate;

use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Reads the path of a store's base link address as the platform builds the store's links
 *
 * That address holds whatever the store's own links start with: a sub-directory of the installation, the store code
 * when store codes are in addresses, and the front controller's name when addresses are not rewritten. An address
 * without a path is the root of its host.
 */
class StoreBasePath implements StoreBasePathInterface
{
    private const ROOT = '/';

    /** What precedes the host in an absolute address */
    private const AUTHORITY = '//';

    /**
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(private readonly StoreManagerInterface $storeManager)
    {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): string
    {
        $store = $this->storeManager->getStore($storeId);
        if (!$store instanceof Store) {
            throw new \LogicException('The store manager answered no store model for store ' . $storeId . '.');
        }
        $address = (string) $store->getBaseUrl(UrlInterface::URL_TYPE_LINK);
        $authority = strpos($address, self::AUTHORITY);
        $path = strpos($address, self::ROOT, $authority === false ? 0 : $authority + strlen(self::AUTHORITY));

        return $path === false ? self::ROOT : substr($address, $path, strcspn($address, '?#', $path));
    }
}
