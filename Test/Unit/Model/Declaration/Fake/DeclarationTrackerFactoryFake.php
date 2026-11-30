<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationTracker;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationTrackerFactoryInterface;

/**
 * Builds the real declaration tracker, as the container's factory would
 */
class DeclarationTrackerFactoryFake implements DeclarationTrackerFactoryInterface
{
    public function create(
        string $pattern,
        StorageKind $storageKind,
        string $provider,
        string $providerUrl,
        string $purpose,
        string $retention
    ): DeclarationTrackerInterface {
        return new DeclarationTracker($pattern, $storageKind, $provider, $providerUrl, $purpose, $retention);
    }
}
