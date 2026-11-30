<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;

/**
 * Builds a tracker taken from a catalogue the way the tracker factory describes one; the other ways are not used
 */
class CatalogTrackerFactoryFake implements TrackerFactoryInterface
{
    public function manual(
        string $pattern,
        StorageKind $kind,
        string $categoryCode,
        string $provider = '',
        string $providerUrl = '',
        string $purpose = '',
        string $retention = ''
    ): TrackerInterface {
        throw new \LogicException('Declaring a catalogue entry never creates a manual tracker.');
    }

    public function observed(
        string $pattern,
        StorageKind $kind,
        string $categoryCode,
        string $provider = '',
        string $providerUrl = '',
        string $purpose = '',
        string $retention = ''
    ): TrackerInterface {
        throw new \LogicException('Declaring a catalogue entry never creates a tracker typed for an observed name.');
    }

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
    ): TrackerInterface {
        return new TrackerFake(
            $pattern,
            $kind,
            $categoryCode,
            $provider,
            $providerUrl,
            $required,
            TrackerInterface::ORIGIN_CATALOG,
            null,
            $reviewed,
            $purposePhrase,
            $retentionPhrase
        );
    }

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
    ): TrackerInterface {
        throw new \LogicException('Declaring a catalogue entry never creates an advisor\'s tracker.');
    }
}
