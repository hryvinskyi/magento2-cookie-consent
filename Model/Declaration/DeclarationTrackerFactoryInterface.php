<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;

/**
 * Creates the trackers of a declaration
 */
interface DeclarationTrackerFactoryInterface
{
    /**
     * A tracker as a declaration shows it
     *
     * @param string $pattern
     * @param StorageKind $storageKind
     * @param string $provider
     * @param string $providerUrl
     * @param string $purpose
     * @param string $retention
     * @return DeclarationTrackerInterface
     */
    public function create(
        string $pattern,
        StorageKind $storageKind,
        string $provider,
        string $providerUrl,
        string $purpose,
        string $retention
    ): DeclarationTrackerInterface;
}
