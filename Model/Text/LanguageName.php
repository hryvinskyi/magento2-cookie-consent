<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text;

use Magento\Framework\Locale\ResolverInterface;

/**
 * Names a language through the runtime's locale data, in the locale the current request reads
 */
class LanguageName implements LanguageNameInterface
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
    public function of(string $locale): string
    {
        $name = \Locale::getDisplayLanguage($locale, $this->localeResolver->getLocale());

        return $name === false ? $locale : $name;
    }
}
