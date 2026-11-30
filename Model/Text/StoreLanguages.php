<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text;

use Hryvinskyi\CookieConsent\Model\Locale\ScopeLocalesInterface;

/**
 * Reads the store views' locales from the locale setting of each scope, inheritance included
 */
class StoreLanguages implements StoreLanguagesInterface
{
    private const DEFAULT_SCOPE = 'default';
    private const STORE_PREFIX = 'store:';
    private const SOURCE_LANGUAGE = 'en';
    private const DEFAULT_LOCALE = 'en_US';

    /**
     * @param ScopeLocalesInterface $scopeLocales
     */
    public function __construct(private readonly ScopeLocalesInterface $scopeLocales)
    {
    }

    /**
     * @inheritDoc
     */
    public function storeLocales(): array
    {
        $locales = [];
        foreach ($this->scopeLocales->locales() as $scope => $locale) {
            if (str_starts_with($scope, self::STORE_PREFIX)) {
                $locales[(int) substr($scope, strlen(self::STORE_PREFIX))] = $locale;
            }
        }
        ksort($locales);

        return $locales;
    }

    /**
     * @inheritDoc
     */
    public function localeOf(int $storeId): string
    {
        $locales = $this->scopeLocales->locales();

        return $locales[self::STORE_PREFIX . $storeId] ?? $locales[self::DEFAULT_SCOPE] ?? self::DEFAULT_LOCALE;
    }

    /**
     * @inheritDoc
     */
    public function speaksDefaultLanguage(int $storeId): bool
    {
        return $this->language($this->localeOf($storeId)) === $this->language($this->localeOf(0));
    }

    /**
     * @inheritDoc
     */
    public function speaksSourceLanguage(int $storeId): bool
    {
        return $this->language($this->localeOf($storeId)) === self::SOURCE_LANGUAGE;
    }

    /**
     * The language subtag of a locale, lower case
     *
     * @param string $locale
     * @return string
     */
    private function language(string $locale): string
    {
        return strtolower(strtok($locale, '_-') ?: $locale);
    }
}
