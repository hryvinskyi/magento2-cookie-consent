<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Model\Locale\ScopeLocalesInterface;

/**
 * The locales of a fixed set of scopes
 */
class ScopeLocalesFake implements ScopeLocalesInterface
{
    /**
     * @param array<string, string> $locales
     */
    public function __construct(private readonly array $locales)
    {
    }

    public function locales(): array
    {
        return $this->locales;
    }
}
