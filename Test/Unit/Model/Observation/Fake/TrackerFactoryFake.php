<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;

/**
 * Creates tracker fakes; a person's tracker as the real factory fixes it, the other two ways the same with their
 * origin
 */
class TrackerFactoryFake implements TrackerFactoryInterface
{
    /**
     * @var list<string>
     */
    public array $manual = [];

    /**
     * @var list<string>
     */
    public array $observed = [];

    public function manual(
        string $pattern,
        StorageKind $kind,
        string $categoryCode,
        string $provider = '',
        string $providerUrl = '',
        string $purpose = '',
        string $retention = ''
    ): TrackerInterface {
        $this->manual[] = $pattern;

        return new TrackerFake($pattern, $kind, $categoryCode, $provider, $providerUrl);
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
        $this->observed[] = $pattern;

        return new TrackerFake(
            $pattern,
            $kind,
            $categoryCode,
            $provider,
            $providerUrl,
            source: TrackerInterface::SOURCE_OBSERVED
        );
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
            $reviewed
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
        return new TrackerFake(
            $pattern,
            $kind,
            $categoryCode,
            $provider,
            $providerUrl,
            false,
            $advisor,
            $confidence,
            $reviewed
        );
    }
}
