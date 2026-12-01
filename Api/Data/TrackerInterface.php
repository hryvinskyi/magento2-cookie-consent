<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * A declared storage item: a name pattern, where it stores, the category a visitor must allow, who sets it, and
 * per store view what it is for and how long it is kept
 *
 * The storage kind, the required flag, the origin and the confidence are fixed when the tracker is created (see
 * the tracker factory), so the contract has no mutator for them. A tracker refers to its category by code.
 *
 * The phrases are the untranslated source wording of a tracker this module or a catalogue of known trackers
 * supplies; a tracker a person typed has none and is worded by its texts. No text is required.
 *
 * @api
 */
interface TrackerInterface
{
    /**
     * The provider of a tracker the store itself sets
     *
     * Stored in place of a name, so the declaration names the store each store view goes by, as its settings say
     * at the time it is read, and follows a renamed store without a save. A provider typed as the store's own name
     * is stored this way too.
     */
    public const PROVIDER_STORE = '@store';

    /** The origin of a tracker a person typed */
    public const ORIGIN_MANUAL = 'manual';

    /** The origin of a tracker taken from a catalogue of known trackers */
    public const ORIGIN_CATALOG = 'catalog';

    /** The source of a tracker a person added by hand, with no name the shop observed behind it */
    public const SOURCE_HAND = 'hand';

    /** The source of a tracker taken from a catalogue of known trackers */
    public const SOURCE_KNOWN = 'known';

    /** The source of a tracker declared for a name the shop observed: by an advisor, or by a person from the inbox */
    public const SOURCE_OBSERVED = 'observed';

    /**
     * The row id; null until the tracker is saved
     *
     * @return int|null
     */
    public function getId(): ?int;

    /**
     * The name pattern, in the tracker-pattern grammar once saved
     *
     * @return string
     */
    public function getPattern(): string;

    /**
     * Declare another name pattern
     *
     * @param string $pattern
     * @return TrackerInterface
     */
    public function setPattern(string $pattern): TrackerInterface;

    /**
     * Where the tracker stores; fixed when the tracker is created
     *
     * @return StorageKind
     */
    public function getStorageKind(): StorageKind;

    /**
     * The code of the category a visitor must allow
     *
     * @return string
     */
    public function getCategoryCode(): string;

    /**
     * Move the tracker into another category, by its code
     *
     * @param string $categoryCode
     * @return TrackerInterface
     */
    public function setCategoryCode(string $categoryCode): TrackerInterface;

    /**
     * Who sets the tracker, as a name; empty when unknown, PROVIDER_STORE when the store sets it
     *
     * @return string
     */
    public function getProvider(): string;

    /**
     * The address of that provider's privacy page; empty when unknown
     *
     * @return string
     */
    public function getProviderUrl(): string;

    /**
     * Name who sets the tracker and where their privacy page is
     *
     * Both are trimmed. The tracker rules refuse a name that is too long or holds a control character, and an
     * address that is not an absolute https address, when the tracker is saved.
     *
     * @param string $name
     * @param string $url empty for none
     * @return TrackerInterface
     */
    public function setProvider(string $name, string $url = ''): TrackerInterface;

    /**
     * Whether the platform cannot work without the tracker; fixed when the tracker is created
     *
     * A required tracker stays in the essential category, keeps its pattern and is never deleted.
     *
     * @return bool
     */
    public function isRequired(): bool;

    /**
     * Where the tracker came from: ORIGIN_MANUAL, ORIGIN_CATALOG, or the code of the advisor that proposed it
     *
     * Fixed when the tracker is created.
     *
     * @return string
     */
    public function getOrigin(): string;

    /**
     * The confidence an advisor's proposal was declared with, from 0 to 1; null for any other origin
     *
     * Fixed when the tracker is created.
     *
     * @return float|null
     */
    public function getConfidence(): ?float;

    /**
     * How the tracker reached the declaration: SOURCE_HAND, SOURCE_KNOWN or SOURCE_OBSERVED
     *
     * Set once, by the tracker factory method that created the tracker, and never changed by a save. Whether the
     * platform needs the tracker is not a source: that is isRequired(), whatever the source.
     *
     * @return string
     */
    public function getSource(): string;

    /**
     * Whether a person declared the tracker or confirmed it; false only for one declared without a person
     *
     * @return bool
     */
    public function isReviewed(): bool;

    /**
     * Record that a person confirmed the tracker; there is no way back to "not reviewed"
     *
     * @return TrackerInterface
     */
    public function markReviewed(): TrackerInterface;

    /**
     * The untranslated source phrase of what the tracker is for; empty for a tracker a person typed
     *
     * @return string
     */
    public function getPurposePhrase(): string;

    /**
     * The untranslated source phrase of how long it is kept; empty for a tracker a person typed
     *
     * @return string
     */
    public function getRetentionPhrase(): string;

    /**
     * The texts a merchant typed, keyed and ordered by store id; 0 is the default text
     *
     * @return array<int, TrackerTextInterface>
     */
    public function getTexts(): array;

    /**
     * The text typed for one store view, or the default text for store 0
     *
     * @param int $storeId
     * @return TrackerTextInterface|null null when none is typed
     */
    public function getText(int $storeId): ?TrackerTextInterface;

    /**
     * Type the text for one store view, or the default text for store 0
     *
     * Both fields are trimmed. A text whose fields are both empty is not kept: setting one removes the store's
     * text. Nothing else is stripped or interpreted; the tracker rules refuse what is too long or holds a control
     * character when the tracker is saved.
     *
     * @param int $storeId
     * @param string $purpose
     * @param string $retention
     * @return TrackerInterface
     */
    public function setText(int $storeId, string $purpose, string $retention): TrackerInterface;

    /**
     * Remove the text of one store view, or the default text for store 0
     *
     * @param int $storeId
     * @return TrackerInterface
     */
    public function removeText(int $storeId): TrackerInterface;
}
