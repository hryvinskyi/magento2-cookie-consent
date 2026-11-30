<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Locale;

/**
 * The locale the store reads at every configuration scope
 *
 * The scopes are the default scope, every website and every store view, the admin ones left out. A scope is named
 * `default`, `website:<id>` or `store:<id>`. The locale is the one the store reads at that scope, inherited from
 * the scope above when the scope has none of its own.
 */
interface ScopeLocalesInterface
{
    /**
     * Each scope's locale code, such as `de_DE`
     *
     * The default scope comes first, then the websites, then the store views, each by id.
     *
     * @return array<string, string>
     */
    public function locales(): array;
}
