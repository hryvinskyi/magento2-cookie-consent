<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Document;

/**
 * Creates the reader's parts of one document, one object per method
 *
 * Each holds the state of one reader, so each document asks for its own.
 */
interface DocumentPartsFactoryInterface
{
    /**
     * The labels of a reader who reads the locale
     *
     * @param string $locale such as `de_DE`
     * @return LabelTranslatorInterface
     */
    public function labels(string $locale): LabelTranslatorInterface;

    /**
     * The times of a reader who reads the locale in the time zone
     *
     * @param string $locale such as `de_DE`
     * @param string $timezone such as `Europe/Berlin`
     * @return TimeFormatterInterface
     */
    public function times(string $locale, string $timezone): TimeFormatterInterface;
}
