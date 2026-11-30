/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The name of a locale's language in the admin's own language, through `Intl`: `de_DE` reads "German" to an admin in
 * English and "Deutsch" to one in German. A runtime that cannot name it shows the locale code.
 */
export function languageName(locale: string, adminLocale: string): string {
    const language = locale.split('_')[0] ?? locale;
    try {
        return new Intl.DisplayNames([adminLocale.replace('_', '-')], { type: 'language' }).of(language) ?? locale;
    } catch {
        return locale;
    }
}
