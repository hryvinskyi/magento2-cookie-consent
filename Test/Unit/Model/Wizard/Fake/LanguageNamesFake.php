<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Model\Locale\LanguageNamesInterface;

/**
 * Names a locale's language from a fixed list; an unlisted locale is named by its code
 */
class LanguageNamesFake implements LanguageNamesInterface
{
    /**
     * @param array<string, string> $names
     */
    public function __construct(private readonly array $names)
    {
    }

    public function name(string $locale): string
    {
        return $this->names[$locale] ?? $locale;
    }
}
