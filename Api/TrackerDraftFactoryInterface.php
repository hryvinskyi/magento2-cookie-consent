<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerDraftInterface;

/**
 * Creates what a person typed for one tracker
 *
 * @api
 */
interface TrackerDraftFactoryInterface
{
    /**
     * A draft of one tracker, every field kept as given
     *
     * @param string $pattern
     * @param StorageKind $storageKind
     * @param string $categoryCode
     * @param string $provider empty when unknown
     * @param string $providerUrl empty for none
     * @param string $purpose empty for none
     * @param string $retention empty for none
     * @return TrackerDraftInterface
     */
    public function create(
        string $pattern,
        StorageKind $storageKind,
        string $categoryCode,
        string $provider = '',
        string $providerUrl = '',
        string $purpose = '',
        string $retention = ''
    ): TrackerDraftInterface;
}
