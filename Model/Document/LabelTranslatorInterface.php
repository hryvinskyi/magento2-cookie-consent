<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Document;

/**
 * Words the module's labels in the language of one reader
 */
interface LabelTranslatorInterface
{
    /**
     * The label in the reader's language, the arguments put in for `%1`, `%2` and so on
     *
     * An argument is inserted as it is: a placeholder written inside an argument stays as written.
     *
     * @param string $phrase the module's source phrase
     * @param list<string> $arguments
     * @return string
     */
    public function translate(string $phrase, array $arguments = []): string;
}
