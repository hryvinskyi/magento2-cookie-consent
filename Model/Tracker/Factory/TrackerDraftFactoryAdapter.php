<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker\Factory;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerDraftInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\TrackerDraftFactoryInterface;

/**
 * Delegates to the generated factory of the tracker draft contract
 */
class TrackerDraftFactoryAdapter implements TrackerDraftFactoryInterface
{
    /**
     * @param TrackerDraftInterfaceFactory $generated
     */
    public function __construct(private readonly TrackerDraftInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        string $pattern,
        StorageKind $storageKind,
        string $categoryCode,
        string $provider = '',
        string $providerUrl = '',
        string $purpose = '',
        string $retention = ''
    ): TrackerDraftInterface {
        return $this->generated->create([
            'pattern' => $pattern,
            'storageKind' => $storageKind,
            'categoryCode' => $categoryCode,
            'provider' => $provider,
            'providerUrl' => $providerUrl,
            'purpose' => $purpose,
            'retention' => $retention,
        ]);
    }
}
