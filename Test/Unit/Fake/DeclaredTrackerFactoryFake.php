<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\DeclaredTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerPatternInterface;
use Hryvinskyi\CookieConsent\Api\DeclaredTrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredTracker;

/**
 * Builds the real declared tracker, as the container's factory would
 */
class DeclaredTrackerFactoryFake implements DeclaredTrackerFactoryInterface
{
    public function create(
        TrackerPatternInterface $pattern,
        StorageKind $kind,
        string $categoryCode,
        bool $required = false
    ): DeclaredTrackerInterface {
        return new DeclaredTracker(new CategoryCodeGrammar(), $pattern, $kind, $categoryCode, $required);
    }
}
