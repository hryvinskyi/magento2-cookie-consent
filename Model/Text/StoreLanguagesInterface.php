<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text;

/**
 * The language each store view speaks, against the default texts' language and the source phrases' language
 *
 * A locale's language is its language subtag: `de_DE` and `de_AT` both speak `de`. The default texts are written
 * in the default scope's locale; the source phrases are English.
 */
interface StoreLanguagesInterface
{
    /**
     * Each store view's locale by store id, in id order; the admin store is not among them
     *
     * @return array<int, string>
     */
    public function storeLocales(): array;

    /**
     * The locale of a store view; the default scope's for the default texts (store 0) and for an unknown store
     *
     * @param int $storeId
     * @return string
     */
    public function localeOf(int $storeId): string;

    /**
     * Whether the store view speaks the language the default texts are written in; always true for store 0
     *
     * @param int $storeId
     * @return bool
     */
    public function speaksDefaultLanguage(int $storeId): bool;

    /**
     * Whether the store view speaks the source phrases' language
     *
     * @param int $storeId
     * @return bool
     */
    public function speaksSourceLanguage(int $storeId): bool;
}
