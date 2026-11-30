<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Section;

use Hryvinskyi\CookieConsent\Model\Locale\LanguageNamesInterface;
use Hryvinskyi\CookieConsent\Model\Locale\ScopeLocalesInterface;
use Hryvinskyi\CookieConsent\Model\Wizard\DataSectionInterface;

/**
 * The language of every scope: `{"<scope id>": {"locale": "de_DE", "language": "German"}}`
 *
 * The locale is the one the store reads at the scope, inherited when the scope has none of its own; the language is
 * its name in the admin user's interface language. The default scope comes first, then the websites, then the store
 * views, each by id.
 */
class LocalesSection implements DataSectionInterface
{
    public const KEY = 'locales';

    /**
     * @param ScopeLocalesInterface $scopeLocales
     * @param LanguageNamesInterface $languageNames
     */
    public function __construct(
        private readonly ScopeLocalesInterface $scopeLocales,
        private readonly LanguageNamesInterface $languageNames
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getKey(): string
    {
        return self::KEY;
    }

    /**
     * @inheritDoc
     *
     * @return array<string, array{locale: string, language: string}>
     */
    public function getData(): array
    {
        $locales = [];
        foreach ($this->scopeLocales->locales() as $scopeId => $locale) {
            $locales[$scopeId] = ['locale' => $locale, 'language' => $this->languageNames->name($locale)];
        }

        return $locales;
    }
}
