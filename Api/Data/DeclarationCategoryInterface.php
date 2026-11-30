<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * One category of a store's cookie declaration, worded as the store's policy words it, with its trackers
 *
 * Immutable. The code is in the category-code grammar. The texts are plain text: whoever prints them escapes them.
 *
 * @api
 */
interface DeclarationCategoryInterface
{
    /**
     * The stable code consent is keyed by
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * The name shown to the visitor
     *
     * @return string
     */
    public function getName(): string;

    /**
     * The description shown to the visitor
     *
     * @return string
     */
    public function getDescription(): string;

    /**
     * Whether the category is always granted and cannot be refused
     *
     * @return bool
     */
    public function isEssential(): bool;

    /**
     * The category's trackers: by provider, ignoring case, a tracker without a provider last; then by pattern
     *
     * @return list<DeclarationTrackerInterface>
     */
    public function getTrackers(): array;
}
