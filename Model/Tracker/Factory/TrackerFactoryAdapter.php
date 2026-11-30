<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker\Factory;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\Tracker;

/**
 * Delegates to the generated factory of the tracker contract
 *
 * Each method hands the generated factory the row's data its way of coming to exist fixes — origin, confidence,
 * reviewed, required, phrases, source — and then hands the tracker its default text where that way has one.
 */
class TrackerFactoryAdapter implements TrackerFactoryInterface
{
    private const DEFAULT_STORE_ID = 0;

    /**
     * @param TrackerInterfaceFactory $generated
     */
    public function __construct(private readonly TrackerInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function manual(
        string $pattern,
        StorageKind $kind,
        string $categoryCode,
        string $provider = '',
        string $providerUrl = '',
        string $purpose = '',
        string $retention = ''
    ): TrackerInterface {
        return $this->typed(
            $pattern,
            $kind,
            $categoryCode,
            $provider,
            $providerUrl,
            $purpose,
            $retention,
            TrackerInterface::SOURCE_HAND
        );
    }

    /**
     * @inheritDoc
     */
    public function observed(
        string $pattern,
        StorageKind $kind,
        string $categoryCode,
        string $provider = '',
        string $providerUrl = '',
        string $purpose = '',
        string $retention = ''
    ): TrackerInterface {
        return $this->typed(
            $pattern,
            $kind,
            $categoryCode,
            $provider,
            $providerUrl,
            $purpose,
            $retention,
            TrackerInterface::SOURCE_OBSERVED
        );
    }

    /**
     * @inheritDoc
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
    ): TrackerInterface {
        return $this->generated->create([
            'data' => [
                Tracker::PATTERN => $pattern,
                Tracker::STORAGE_KIND => $kind->value,
                Tracker::CATEGORY_CODE => $categoryCode,
                Tracker::IS_REQUIRED => (int) $required,
                Tracker::ORIGIN => TrackerInterface::ORIGIN_CATALOG,
                Tracker::CONFIDENCE => null,
                Tracker::IS_REVIEWED => (int) $reviewed,
                Tracker::PURPOSE_PHRASE => $purposePhrase,
                Tracker::RETENTION_PHRASE => $retentionPhrase,
                Tracker::SOURCE => TrackerInterface::SOURCE_KNOWN,
            ],
        ])->setProvider($provider, $providerUrl);
    }

    /**
     * @inheritDoc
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
    ): TrackerInterface {
        return $this->generated->create([
            'data' => [
                Tracker::PATTERN => $pattern,
                Tracker::STORAGE_KIND => $kind->value,
                Tracker::CATEGORY_CODE => $categoryCode,
                Tracker::IS_REQUIRED => 0,
                Tracker::ORIGIN => $advisor,
                Tracker::CONFIDENCE => $confidence,
                Tracker::IS_REVIEWED => (int) $reviewed,
                Tracker::PURPOSE_PHRASE => null,
                Tracker::RETENTION_PHRASE => null,
                Tracker::SOURCE => TrackerInterface::SOURCE_OBSERVED,
            ],
        ])->setProvider($provider, $providerUrl)->setText(self::DEFAULT_STORE_ID, $purpose, $retention);
    }

    /**
     * A tracker a person typed, of the source the calling method names
     *
     * @param string $pattern
     * @param StorageKind $kind
     * @param string $categoryCode
     * @param string $provider
     * @param string $providerUrl
     * @param string $purpose
     * @param string $retention
     * @param string $source
     * @return TrackerInterface
     */
    private function typed(
        string $pattern,
        StorageKind $kind,
        string $categoryCode,
        string $provider,
        string $providerUrl,
        string $purpose,
        string $retention,
        string $source
    ): TrackerInterface {
        return $this->generated->create([
            'data' => [
                Tracker::PATTERN => $pattern,
                Tracker::STORAGE_KIND => $kind->value,
                Tracker::CATEGORY_CODE => $categoryCode,
                Tracker::IS_REQUIRED => 0,
                Tracker::ORIGIN => TrackerInterface::ORIGIN_MANUAL,
                Tracker::CONFIDENCE => null,
                Tracker::IS_REVIEWED => 1,
                Tracker::PURPOSE_PHRASE => null,
                Tracker::RETENTION_PHRASE => null,
                Tracker::SOURCE => $source,
            ],
        ])->setProvider($provider, $providerUrl)->setText(self::DEFAULT_STORE_ID, $purpose, $retention);
    }
}
