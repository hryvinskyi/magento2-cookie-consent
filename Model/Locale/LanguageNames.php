<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Locale;

use Magento\Framework\Locale\ResolverInterface;

/**
 * Names a language with the intl extension's display name, in the locale the locale resolver gives
 *
 * In the admin the resolver gives the signed-in user's interface locale. The intl extension answers an unknown
 * language with its code; such an answer, or none, is given back as the locale code asked about.
 */
class LanguageNames implements LanguageNamesInterface
{
    /**
     * @param ResolverInterface $localeResolver
     */
    public function __construct(private readonly ResolverInterface $localeResolver)
    {
    }

    /**
     * @inheritDoc
     */
    public function name(string $locale): string
    {
        $name = \Locale::getDisplayLanguage($locale, (string) $this->localeResolver->getLocale());

        return $name === false || $name === \Locale::getPrimaryLanguage($locale) ? $locale : $name;
    }
}
