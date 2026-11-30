<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Locale;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Locale\Resolver;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Reads the locale setting once per scope from the configuration, which resolves the inheritance itself
 *
 * The websites and store views come from the store manager, which holds them in memory, so the only reads are the
 * configuration's. A scope whose stored locale is empty or not text falls back to the default scope's, and the
 * default scope's to the platform's own default locale.
 */
class ScopeLocales implements ScopeLocalesInterface
{
    public const XML_PATH_LOCALE = 'general/locale/code';

    private const DEFAULT_SCOPE = 'default';
    private const WEBSITE_PREFIX = 'website:';
    private const STORE_PREFIX = 'store:';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * @inheritDoc
     */
    public function locales(): array
    {
        $default = $this->read(ScopeConfigInterface::SCOPE_TYPE_DEFAULT, null) ?? Resolver::DEFAULT_LOCALE;
        $locales = [self::DEFAULT_SCOPE => $default];

        $websiteIds = [];
        foreach ($this->storeManager->getWebsites() as $website) {
            $websiteIds[] = (int) $website->getId();
        }
        sort($websiteIds);
        foreach ($websiteIds as $id) {
            $locales[self::WEBSITE_PREFIX . $id] = $this->read(ScopeInterface::SCOPE_WEBSITES, $id) ?? $default;
        }

        $storeIds = [];
        foreach ($this->storeManager->getStores() as $store) {
            $storeIds[] = (int) $store->getId();
        }
        sort($storeIds);
        foreach ($storeIds as $id) {
            $locales[self::STORE_PREFIX . $id] = $this->read(ScopeInterface::SCOPE_STORES, $id) ?? $default;
        }

        return $locales;
    }

    /**
     * The locale code stored for a scope, inheritance included
     *
     * @param string $scopeType
     * @param int|null $scopeId null for the default scope
     * @return string|null null when the value is empty or not text
     */
    private function read(string $scopeType, ?int $scopeId): ?string
    {
        $value = $this->scopeConfig->getValue(self::XML_PATH_LOCALE, $scopeType, $scopeId);
        $locale = is_string($value) ? trim($value) : '';

        return $locale === '' ? null : $locale;
    }
}
