<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\StoreCoverageInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;

/**
 * Which texts a store view shows in its own language, and which store views show texts in another one
 *
 * A visitor reads a tracker's purpose from the store view's text, else the default text, else the tracker's
 * source phrase as the store view's storefront translates it. The text is the store view's own when it is the store
 * view's text; or the default text, when the store view's locale speaks the language of the default texts (the
 * default scope's locale); or the source phrase, when the store view's storefront translates it to something else
 * or the store view's locale speaks the phrases' source language, English. Languages are compared, not locales:
 * `en_GB` speaks the language of `en_US`.
 *
 * @api
 */
interface TextCoverageInterface
{
    /**
     * Whether the store view shows the tracker's purpose in its own language
     *
     * For the default texts (store 0) the default purpose, typed or a source phrase, is always their own: true when
     * the tracker has a purpose at all.
     *
     * @param TrackerInterface $tracker
     * @param int $storeId
     * @return bool false as well when the tracker has no purpose at all
     */
    public function trackerHasOwnText(TrackerInterface $tracker, int $storeId): bool;

    /**
     * Each store view of another language than the default texts that shows a text of another language, by id
     *
     * Only the store views whose locale speaks another language than the default texts are asked.
     *
     * @return list<StoreCoverageInterface>
     */
    public function storesShowingOtherLanguage(): array;
}
