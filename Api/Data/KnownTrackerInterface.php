<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * One entry of a catalogue of known trackers: a storage item somebody already knows, ready to be declared
 *
 * Immutable and valid by construction (see the known tracker factory): the pattern is in the tracker-pattern
 * grammar, the category code in the category-code grammar, the provider is a plain name, its address is empty or
 * an absolute https address, both phrases are plain, non-empty source phrases, and a required entry suggests the
 * essential category. The purpose and the retention are untranslated source phrases of the module that ships the
 * catalogue; each store translates them.
 *
 * @api
 */
interface KnownTrackerInterface
{
    /**
     * The code of the essential category, which the module installs under this code and which never changes
     *
     * A required entry suggests this category and no other.
     */
    public const ESSENTIAL_CATEGORY_CODE = 'necessary';

    /**
     * The name pattern, in the tracker-pattern grammar
     *
     * @return string
     */
    public function getPattern(): string;

    /**
     * Where the item is stored
     *
     * @return StorageKind
     */
    public function getStorageKind(): StorageKind;

    /**
     * The code of the category the catalogue suggests
     *
     * @return string
     */
    public function getCategoryCode(): string;

    /**
     * Who writes the item, as a name; TrackerInterface::PROVIDER_STORE when the store writes it
     *
     * @return string
     */
    public function getProvider(): string;

    /**
     * The address of that provider's privacy page; empty when the catalogue names none
     *
     * @return string
     */
    public function getProviderUrl(): string;

    /**
     * The untranslated source phrase of what the item is for
     *
     * @return string
     */
    public function getPurposePhrase(): string;

    /**
     * The untranslated source phrase of how long the item is kept
     *
     * @return string
     */
    public function getRetentionPhrase(): string;

    /**
     * Whether the platform cannot work without the item: losing it breaks a flow or a security check
     *
     * A tracker declared from a required entry stays in the essential category and is never deleted.
     *
     * @return bool
     */
    public function isRequired(): bool;
}
