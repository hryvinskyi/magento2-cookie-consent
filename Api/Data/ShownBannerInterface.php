<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What the visitor was shown before the record's decision, as the snapshot the record names holds it
 *
 * The banner's title, message and button labels — or, for a decision a browser privacy signal made, the notice
 * shown instead of a banner — and how many trackers and categories the declaration listed. Every text is what the
 * store showed, to be printed as text, never as markup. A snapshot stored before the banner's wording was kept has
 * none, and says so.
 *
 * @api
 */
interface ShownBannerInterface
{
    /**
     * Whether the snapshot holds the banner's wording at all
     *
     * @return bool
     */
    public function hasWording(): bool;

    /**
     * Whether the privacy-signal notice was shown instead of a banner
     *
     * @return bool
     */
    public function isSignalNotice(): bool;

    /**
     * The banner's title; empty for the notice, which has none, and without wording
     *
     * @return string
     */
    public function getTitle(): string;

    /**
     * The banner's message, or the notice's text; empty without wording
     *
     * @return string
     */
    public function getMessage(): string;

    /**
     * The labels of the banner's buttons in the order drawn: accept all, reject all, let me choose
     *
     * Empty for the notice, whose two buttons are the storefront's fixed phrases, not wording a store sets, and
     * empty without wording.
     *
     * @return list<string>
     */
    public function getButtonLabels(): array;

    /**
     * Whether the snapshot holds the declaration the visitor could read
     *
     * @return bool
     */
    public function hasDeclaration(): bool;

    /**
     * How many trackers the declaration listed, all categories together; 0 without a declaration
     *
     * @return int
     */
    public function getTrackerCount(): int;

    /**
     * How many categories the declaration listed; 0 without a declaration
     *
     * @return int
     */
    public function getCategoryCount(): int;
}
