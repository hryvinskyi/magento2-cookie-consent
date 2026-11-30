<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What a person typed for one tracker in the declaration editor, before the tracker rules judge it
 *
 * Immutable and plain text: every field is kept as given, and the rules refuse what is out of grammar or too long
 * when the draft is written. The purpose and the retention are the texts of the scope being edited: the default
 * texts, or one store view's. Built through Hryvinskyi\CookieConsent\Api\TrackerDraftFactoryInterface.
 *
 * @api
 */
interface TrackerDraftInterface
{
    /**
     * The name pattern, in the tracker-pattern grammar once saved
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
     * Who sets the tracker; empty when unknown
     *
     * @return string
     */
    public function getProvider(): string;

    /**
     * The address of the provider's privacy page; empty for none
     *
     * @return string
     */
    public function getProviderUrl(): string;

    /**
     * What the tracker is for, in the language of the scope being edited; empty for none
     *
     * @return string
     */
    public function getPurpose(): string;

    /**
     * How long what it stores is kept, in the language of the scope being edited; empty for none
     *
     * @return string
     */
    public function getRetention(): string;
}
