<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * The grammar of a category code
 *
 * A code is a plain string wherever it travels (the consent cookie, the REST contract, mappings in di.xml, the
 * browser); this is the one place that says which strings are codes.
 *
 * @api
 */
interface CategoryCodeGrammarInterface
{
    /**
     * A lower-case letter, then up to 31 lower-case letters, digits or underscores
     *
     * Without delimiters, so the same text serves a regular expression in any language and an HTML pattern.
     */
    public const PATTERN = '^[a-z][a-z0-9_]{0,31}$';

    /**
     * Whether the string is a category code
     *
     * @param string $code
     * @return bool
     */
    public function isValid(string $code): bool;
}
