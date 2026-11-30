<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * One tracker as a store's cookie declaration shows it to a visitor of that store
 *
 * Immutable. Each text is the store's text, else the default text, else the tracker's phrase as that store's
 * storefront translates it, else empty. Every value is plain text as stored: whoever prints it escapes it, and
 * prints the provider's address as a link only when it is an https address.
 *
 * @api
 */
interface DeclarationTrackerInterface
{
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
     * Who sets the tracker; empty when unknown
     *
     * @return string
     */
    public function getProvider(): string;

    /**
     * The address of the provider's privacy page; empty when unknown
     *
     * @return string
     */
    public function getProviderUrl(): string;

    /**
     * What the tracker is for; empty when nothing says
     *
     * @return string
     */
    public function getPurpose(): string;

    /**
     * How long what it stores is kept; empty when nothing says
     *
     * @return string
     */
    public function getRetention(): string;
}
