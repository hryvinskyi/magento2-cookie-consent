<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Cookie;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The consent cookie's attributes from the consent cookie's name for the request and the store's own cookie settings
 * and addresses
 *
 * The name is the configured one, or its test variant in a test request.
 * Path and domain are the store's cookie path and domain settings; with no path set, the path of the store's base
 * address. `Secure` holds when the store's ordinary (non-secure) base address is HTTPS already, so that every page
 * of the store is served over HTTPS: a script on a plain HTTP page could not write a secure cookie. `SameSite` is
 * `Lax`. Nothing but the name depends on the request.
 */
class StoreCookieAttributes implements CookieAttributesInterface
{
    public const XML_PATH_COOKIE_PATH = 'web/cookie/cookie_path';
    public const XML_PATH_COOKIE_DOMAIN = 'web/cookie/cookie_domain';

    private const SAME_SITE = 'Lax';
    private const ROOT = '/';

    /** The path of an absolute address: from the slash after the host to the query or fragment */
    private const BASE_PATH = '#^[a-z][a-z0-9+.-]*://[^/?\#]*(/[^?\#]*)#i';

    /**
     * @param ConsentCookieNameInterface $cookieName
     * @param StoreManagerInterface $storeManager
     * @param ScopeConfigInterface $scopeConfig
     * @param CookieAttributesFactory $attributesFactory
     */
    public function __construct(
        private readonly ConsentCookieNameInterface $cookieName,
        private readonly StoreManagerInterface $storeManager,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly CookieAttributesFactory $attributesFactory
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): CookieAttributes
    {
        $store = $this->storeManager->getStore($storeId);
        if (!$store instanceof Store) {
            throw new \LogicException('The store manager answered no store model for store ' . $storeId . '.');
        }
        $base = (string) $store->getBaseUrl(UrlInterface::URL_TYPE_WEB, false);

        return $this->attributesFactory->create([
            'name' => $this->cookieName->name(),
            'path' => $this->setting(self::XML_PATH_COOKIE_PATH, $storeId) ?: $this->basePath($base),
            'domain' => $this->setting(self::XML_PATH_COOKIE_DOMAIN, $storeId),
            'secure' => str_starts_with(strtolower($base), 'https://'),
            'sameSite' => self::SAME_SITE,
        ]);
    }

    /**
     * A text setting of the store, trimmed; empty when it is not set
     *
     * @param string $path
     * @param int $storeId
     * @return string
     */
    private function setting(string $path, int $storeId): string
    {
        $value = $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);

        return is_string($value) ? trim($value) : '';
    }

    /**
     * The path of the store's base address; the root when it has none
     *
     * @param string $base
     * @return string
     */
    private function basePath(string $base): string
    {
        return preg_match(self::BASE_PATH, $base, $match) === 1 ? $match[1] : self::ROOT;
    }
}
