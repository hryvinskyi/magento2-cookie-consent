<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text;

/**
 * The name of a locale's language in the language of the person reading it
 */
interface LanguageNameInterface
{
    /**
     * The language of a locale named for the current admin user: `de_DE` reads "German" to one in English
     *
     * @param string $locale such as `de_DE`
     * @return string the locale's code when the runtime cannot name it
     */
    public function of(string $locale): string;
}
