<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;

/**
 * Creates the entries of a catalogue of known trackers
 *
 * The only way a catalogue builds its entries, so no catalogue is trusted to have checked them: what an entry may
 * not be is refused here, when it is created.
 *
 * @api
 */
interface KnownTrackerFactoryInterface
{
    /**
     * A catalogue entry
     *
     * @param string $pattern in the tracker-pattern grammar
     * @param StorageKind $kind
     * @param string $categoryCode the category the catalogue suggests, in the category-code grammar
     * @param string $provider who writes the item: not empty, at most 100 characters, no surrounding whitespace,
     *     no control character
     * @param string $providerUrl empty, or an absolute https address of at most 1024 characters
     * @param string $purposePhrase the untranslated source phrase of what it is for: not empty, at most 1000
     *     characters, no surrounding whitespace, no control character
     * @param string $retentionPhrase the untranslated source phrase of how long it is kept: not empty, at most 100
     *     characters, no surrounding whitespace, no control character
     * @param bool $required whether the platform cannot work without it; a required entry suggests the essential
     *     category, KnownTrackerInterface::ESSENTIAL_CATEGORY_CODE
     * @return KnownTrackerInterface
     * @throws \InvalidArgumentException a value the entry may not hold; the message names the pattern and the value
     */
    public function create(
        string $pattern,
        StorageKind $kind,
        string $categoryCode,
        string $provider,
        string $providerUrl,
        string $purposePhrase,
        string $retentionPhrase,
        bool $required
    ): KnownTrackerInterface;
}
