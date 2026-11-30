<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text;

/**
 * Whether the text a store view shows is its own, for one field read as store text, else default text, else the
 * source phrase translated
 *
 * The field shows the first of the three that is not empty. The store view's text is its own. The default text is
 * its own when the store view speaks the default texts' language. The source phrase is its own when the store view
 * translates it to something else, or speaks the phrases' language.
 */
class OwnTextRule
{
    /**
     * Whether the field the store view shows is its own
     *
     * @param string $storeText the store view's typed text
     * @param string $defaultText the typed default text
     * @param string $phrase the untranslated source phrase
     * @param string $wording the phrase as the store view's storefront translates it; ignored without a phrase
     * @param bool $speaksDefaultLanguage whether the store view speaks the default texts' language
     * @param bool $speaksSourceLanguage whether the store view speaks the source phrases' language
     * @return bool false as well when the field is empty everywhere
     */
    public function isOwn(
        string $storeText,
        string $defaultText,
        string $phrase,
        string $wording,
        bool $speaksDefaultLanguage,
        bool $speaksSourceLanguage
    ): bool {
        if ($storeText !== '') {
            return true;
        }
        if ($defaultText !== '') {
            return $speaksDefaultLanguage;
        }

        return $phrase !== '' && ($speaksSourceLanguage || $wording !== $phrase);
    }

    /**
     * Whether the store view shows the field at all
     *
     * @param string $storeText
     * @param string $defaultText
     * @param string $phrase
     * @return bool
     */
    public function isShown(string $storeText, string $defaultText, string $phrase): bool
    {
        return $storeText !== '' || $defaultText !== '' || $phrase !== '';
    }

    /**
     * Whether the source phrase is what the store view shows and its translation decides whether it is its own
     *
     * @param string $storeText
     * @param string $defaultText
     * @param string $phrase
     * @param bool $speaksSourceLanguage
     * @return bool
     */
    public function needsWording(
        string $storeText,
        string $defaultText,
        string $phrase,
        bool $speaksSourceLanguage
    ): bool {
        return $storeText === '' && $defaultText === '' && $phrase !== '' && !$speaksSourceLanguage;
    }
}
