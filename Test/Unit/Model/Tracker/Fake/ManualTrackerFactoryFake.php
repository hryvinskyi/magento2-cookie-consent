<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;

/**
 * Creates the tracker a person typed as the real factory fixes it: source "hand", reviewed, the purpose and the
 * retention its default text; the other ways a tracker comes to exist are not part of the editor
 */
class ManualTrackerFactoryFake implements TrackerFactoryInterface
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
        $tracker = new TrackerFake($pattern, $kind, $categoryCode, $provider, $providerUrl);

        return $tracker->setText(0, $purpose, $retention);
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
        throw new \LogicException('The editor declares only trackers a person typed.');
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
        throw new \LogicException('The editor declares only trackers a person typed.');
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
        throw new \LogicException('The editor declares only trackers a person typed.');
    }
}
