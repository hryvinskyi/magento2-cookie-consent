<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;

/**
 * Creates tracker fakes the way the real factory fixes each way a tracker comes to exist, and notes which way
 * was asked for
 */
class RecordingTrackerFactory implements TrackerFactoryInterface
{
    /**
     * The method of every call, in order
     *
     * @var list<string>
     */
    public array $calls = [];

    public function manual(
        string $pattern,
        StorageKind $kind,
        string $categoryCode,
        string $provider = '',
        string $providerUrl = '',
        string $purpose = '',
        string $retention = ''
    ): TrackerInterface {
        $this->calls[] = 'manual';

        return (new TrackerFake($pattern, $kind, $categoryCode, $provider, $providerUrl))
            ->setText(0, $purpose, $retention);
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
        $this->calls[] = 'observed';

        return (new TrackerFake($pattern, $kind, $categoryCode, $provider, $providerUrl))
            ->setText(0, $purpose, $retention);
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
        $this->calls[] = 'known';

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
        $this->calls[] = 'proposed';

        return (new TrackerFake(
            $pattern,
            $kind,
            $categoryCode,
            $provider,
            $providerUrl,
            false,
            $advisor,
            $confidence,
            $reviewed
        ))->setText(0, $purpose, $retention);
    }
}
