<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * One category as the declaration editor lists it for one store view, or for the default texts (store 0)
 *
 * The texts are raw, as stored: the default text a person typed, the untranslated source phrases, and the store
 * view's own text. Beside them is what the scope shows where its own text leaves a field empty — the fallback — so the
 * editor can preview what visitors read without a round trip. The counts are of what refers to the category by code:
 * a category either counts more than zero of is not deleted. Immutable.
 *
 * @api
 */
interface CategoryEditorRowInterface
{
    /**
     * The stable code consent is keyed by
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * Whether this is the one category that is always granted
     *
     * @return bool
     */
    public function isEssential(): bool;

    /**
     * Whether visitors are asked about the category
     *
     * @return bool
     */
    public function isOffered(): bool;

    /**
     * The display position; ties are broken by code
     *
     * @return int
     */
    public function getSortOrder(): int;

    /**
     * The untranslated source phrase of the name; empty for a merchant's own category
     *
     * @return string
     */
    public function getNamePhrase(): string;

    /**
     * The untranslated source phrase of the description; empty for a merchant's own category
     *
     * @return string
     */
    public function getDescriptionPhrase(): string;

    /**
     * The default text as typed; null when none is
     *
     * @return CategoryTextInterface|null
     */
    public function getDefaultText(): ?CategoryTextInterface;

    /**
     * The store view's own text as typed; null when none is, and always for the default texts
     *
     * @return CategoryTextInterface|null
     */
    public function getStoreText(): ?CategoryTextInterface;

    /**
     * Whether the scope shows the category in its own language, name and description both
     *
     * For the default texts it is true whenever both are shown at all.
     *
     * @return bool
     */
    public function hasOwnText(): bool;

    /**
     * The name the scope shows where its own text leaves the name empty
     *
     * For a store view: the default text's name, else the name phrase as the store view's storefront translates it.
     * For the default texts: the name phrase as written. Empty when there is nothing to fall back to.
     *
     * @return string
     */
    public function getFallbackName(): string;

    /**
     * The description the scope shows where its own text leaves the description empty, found as the name's is
     *
     * @return string
     */
    public function getFallbackDescription(): string;

    /**
     * How many declared trackers name the category
     *
     * @return int
     */
    public function getTrackerCount(): int;

    /**
     * How many stored blocking rules, active or not, name the category
     *
     * @return int
     */
    public function getRuleCount(): int;
}
