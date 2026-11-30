<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\ViewModel\Admin;

/**
 * The wording one consent admin page's island shows, translated for its document
 *
 * Each page translates exactly the keys its island asks for, which the page's contract lists
 * (`Test/_contract/admin-pages/<page>-phrases.json`). Every read translates into the locale active at that moment.
 */
interface PagePhrasesInterface
{
    /**
     * Every phrase the page's island asks for, translated
     *
     * @return array<string, string> Translated texts keyed by phrase key, in key order
     */
    public function getPhrases(): array;
}
