<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Text\Fake;

use Hryvinskyi\CookieConsent\Model\Text\StoreLanguagesInterface;

/**
 * Store views with the locales the test sets; the default texts are in the default locale, the phrases English
 */
class StoreLanguagesFake implements StoreLanguagesInterface
{
    /**
     * @param array<int, string> $locales each store view's locale by id
     * @param string $defaultLocale
     */
    public function __construct(
        private readonly array $locales,
        private readonly string $defaultLocale = 'en_US'
    ) {
    }

    public function storeLocales(): array
    {
        return $this->locales;
    }

    public function localeOf(int $storeId): string
    {
        return $this->locales[$storeId] ?? $this->defaultLocale;
    }

    public function speaksDefaultLanguage(int $storeId): bool
    {
        return substr($this->localeOf($storeId), 0, 2) === substr($this->defaultLocale, 0, 2);
    }

    public function speaksSourceLanguage(int $storeId): bool
    {
        return substr($this->localeOf($storeId), 0, 2) === 'en';
    }
}
