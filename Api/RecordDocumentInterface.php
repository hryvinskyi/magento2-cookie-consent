<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Magento\Framework\Exception\NoSuchEntityException;

/**
 * One stored record as a document to hand to the visitor it is about, or to an authority
 *
 * The document holds what the record's detail holds: the choice and when it was made, each category allowed, not
 * allowed or always on, where it was made, the store view, the revision, when the visitor is asked again, when the
 * record is deleted, what the visitor was shown and the history of the consent id. It never holds the caller's
 * address or user agent. A test-mode record says so on its first line.
 *
 * @api
 */
interface RecordDocumentInterface
{
    /**
     * The record stored under the consent id as a PDF
     *
     * Labels are in the locale, times in the time zone with their offset shown; texts the store or the visitor
     * wrote are printed as they were stored.
     *
     * @param string $consentId upper case is lowered first
     * @param string $locale the reader's locale code, such as `de_DE`
     * @param string $timezone the reader's time zone, such as `Europe/Berlin`
     * @return string the PDF's bytes
     * @throws NoSuchEntityException when the id is not a lower-case UUID v4 or names no record
     */
    public function pdf(string $consentId, string $locale, string $timezone): string;
}
