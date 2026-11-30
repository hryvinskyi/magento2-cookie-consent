<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Locale;

/**
 * The name of a locale's language, as the person reading the admin reads it
 */
interface LanguageNamesInterface
{
    /**
     * The language of the locale, named in the admin user's interface locale
     *
     * `de_DE` is "German" to an English reader and "Deutsch" to a German one.
     *
     * @param string $locale a locale code such as `de_DE`
     * @return string the locale code itself when no name is known for it
     */
    public function name(string $locale): string;
}
