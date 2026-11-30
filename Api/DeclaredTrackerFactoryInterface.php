<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\DeclaredTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerPatternInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;

/**
 * Creates declared trackers
 *
 * @api
 */
interface DeclaredTrackerFactoryInterface
{
    /**
     * A declared tracker
     *
     * @param TrackerPatternInterface $pattern
     * @param StorageKind $kind
     * @param string $categoryCode in the category-code grammar
     * @param bool $required whether the platform cannot work without it
     * @return DeclaredTrackerInterface
     * @throws InvalidPatternException
     */
    public function create(
        TrackerPatternInterface $pattern,
        StorageKind $kind,
        string $categoryCode,
        bool $required = false
    ): DeclaredTrackerInterface;
}
