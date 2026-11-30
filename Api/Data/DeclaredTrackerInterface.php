<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * The least a tracker matcher needs to know of a declared tracker
 *
 * @api
 */
interface DeclaredTrackerInterface
{
    /**
     * The name pattern
     *
     * @return TrackerPatternInterface
     */
    public function getPattern(): TrackerPatternInterface;

    /**
     * Where the tracker stores
     *
     * @return StorageKind
     */
    public function getStorageKind(): StorageKind;

    /**
     * The code of the category that must be granted, in the category-code grammar
     *
     * @return string
     */
    public function getCategoryCode(): string;

    /**
     * Whether the platform cannot work without the tracker
     *
     * @return bool
     */
    public function isRequired(): bool;
}
