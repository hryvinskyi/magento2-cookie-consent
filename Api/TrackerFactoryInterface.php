<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;

/**
 * Creates trackers, one method for each way a tracker comes to exist
 *
 * The method fixes the origin, the confidence, whether a person reviewed the tracker and its source, so no caller
 * can describe a mixture of two ways. Nothing is checked until the tracker is saved through the repository.
 *
 * @api
 */
interface TrackerFactoryInterface
{
    /**
     * A tracker a person typed: origin "manual", source "hand", reviewed, not required, no confidence
     *
     * The purpose and the retention become the default text (store 0); both empty, and the tracker has no text.
     *
     * @param string $pattern in the tracker-pattern grammar
     * @param StorageKind $kind
     * @param string $categoryCode
     * @param string $provider
     * @param string $providerUrl
     * @param string $purpose
     * @param string $retention
     * @return TrackerInterface
     */
    public function manual(
        string $pattern,
        StorageKind $kind,
        string $categoryCode,
        string $provider = '',
        string $providerUrl = '',
        string $purpose = '',
        string $retention = ''
    ): TrackerInterface;

    /**
     * A tracker a person typed for a name the shop observed: as manual(), but of source "observed"
     *
     * The purpose and the retention become the default text (store 0); both empty, and the tracker has no text.
     *
     * @param string $pattern in the tracker-pattern grammar
     * @param StorageKind $kind
     * @param string $categoryCode
     * @param string $provider
     * @param string $providerUrl
     * @param string $purpose
     * @param string $retention
     * @return TrackerInterface
     */
    public function observed(
        string $pattern,
        StorageKind $kind,
        string $categoryCode,
        string $provider = '',
        string $providerUrl = '',
        string $purpose = '',
        string $retention = ''
    ): TrackerInterface;

    /**
     * A tracker taken from a catalogue of known trackers: origin "catalog", source "known", no confidence, no text
     *
     * It is worded by its phrases, which each store translates.
     *
     * @param string $pattern in the tracker-pattern grammar
     * @param StorageKind $kind
     * @param string $categoryCode
     * @param string $provider
     * @param string $providerUrl
     * @param string $purposePhrase the untranslated source phrase of what it is for
     * @param string $retentionPhrase the untranslated source phrase of how long it is kept
     * @param bool $required whether the platform cannot work without it
     * @param bool $reviewed true when a person took it, false when it was declared for them
     * @return TrackerInterface
     */
    public function known(
        string $pattern,
        StorageKind $kind,
        string $categoryCode,
        string $provider,
        string $providerUrl,
        string $purposePhrase,
        string $retentionPhrase,
        bool $required,
        bool $reviewed = true
    ): TrackerInterface;

    /**
     * An advisor's proposal that was declared: the origin is the advisor's code, the confidence its own, the source
     * "observed"; not required
     *
     * The purpose and the retention become the default text (store 0); both empty, and the tracker has no text.
     *
     * @param string $pattern in the tracker-pattern grammar
     * @param StorageKind $kind
     * @param string $categoryCode
     * @param string $provider
     * @param string $providerUrl
     * @param string $purpose
     * @param string $retention
     * @param string $advisor the advisor's code, in the category-code grammar
     * @param float $confidence from 0 to 1
     * @param bool $reviewed true when a person accepted it, false when it was declared automatically
     * @return TrackerInterface
     */
    public function proposed(
        string $pattern,
        StorageKind $kind,
        string $categoryCode,
        string $provider,
        string $providerUrl,
        string $purpose,
        string $retention,
        string $advisor,
        float $confidence,
        bool $reviewed
    ): TrackerInterface;
}
