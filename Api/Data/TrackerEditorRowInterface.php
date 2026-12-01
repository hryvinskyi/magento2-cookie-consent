<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * One declared tracker as the declaration editor shows it for one store view, or for the default texts
 *
 * The texts are raw, as stored: the default text a person typed, the source phrases, and the store view's own text.
 * Nothing is resolved or translated, since that is what the editor edits. Whether the platform needs the tracker
 * ("built in") is isRequired(), whatever the source. Immutable.
 *
 * @api
 */
interface TrackerEditorRowInterface
{
    /**
     * The tracker's id
     *
     * @return int
     */
    public function getId(): int;

    /**
     * The name pattern
     *
     * @return string
     */
    public function getPattern(): string;

    /**
     * Where the tracker stores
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
     * Who sets the tracker; empty when unknown, TrackerInterface::PROVIDER_STORE when the store sets it
     *
     * @return string
     */
    public function getProvider(): string;

    /**
     * The provider's privacy page; empty when unknown
     *
     * @return string
     */
    public function getProviderUrl(): string;

    /**
     * Whether the platform cannot work without the tracker
     *
     * @return bool
     */
    public function isRequired(): bool;

    /**
     * TrackerInterface::ORIGIN_MANUAL, TrackerInterface::ORIGIN_CATALOG, or the code of the advisor that proposed it
     *
     * @return string
     */
    public function getOrigin(): string;

    /**
     * The confidence an advisor's proposal was declared with; null for any other origin
     *
     * @return float|null
     */
    public function getConfidence(): ?float;

    /**
     * Whether a person declared or confirmed the tracker
     *
     * @return bool
     */
    public function isReviewed(): bool;

    /**
     * How the tracker reached the declaration: one of TrackerInterface's SOURCE_ constants
     *
     * @return string
     */
    public function getSource(): string;

    /**
     * When the tracker was declared, in UTC
     *
     * @return \DateTimeImmutable
     */
    public function getCreatedAt(): \DateTimeImmutable;

    /**
     * The default text as typed; null when none is
     *
     * @return TrackerTextInterface|null
     */
    public function getDefaultText(): ?TrackerTextInterface;

    /**
     * The untranslated source phrase of the purpose; empty for a tracker a person typed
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
     * The store view's own text as typed; null when none is, and always for the default texts
     *
     * @return TrackerTextInterface|null
     */
    public function getStoreText(): ?TrackerTextInterface;

    /**
     * Whether the store view shows the purpose in its own language, as the text coverage decides
     *
     * @return bool
     */
    public function hasOwnText(): bool;

    /**
     * Whether a person still needs to write a purpose
     *
     * True when there is none at all, or the store view shows one in another language: exactly when it has no text
     * of its own.
     *
     * @return bool
     */
    public function needsText(): bool;

    /**
     * The tracker's net change since the policy revision was last raised; null when it did not change
     *
     * @return TrackerChangeKind|null never Removed
     */
    public function getChange(): ?TrackerChangeKind;

    /**
     * Whether how long it is kept follows the consent lifetime setting and is not edited
     *
     * True only for the shop's own consent cookie, declared under the configured cookie name.
     *
     * @return bool
     */
    public function retentionFollowsLifetime(): bool;
}
