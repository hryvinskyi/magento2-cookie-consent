<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Catalog\Factory;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\KnownTrackerFactoryInterface;

/**
 * Delegates to the generated factory of the catalogue entry contract
 */
class KnownTrackerFactoryAdapter implements KnownTrackerFactoryInterface
{
    /**
     * @param KnownTrackerInterfaceFactory $generated
     */
    public function __construct(private readonly KnownTrackerInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        string $pattern,
        StorageKind $kind,
        string $categoryCode,
        string $provider,
        string $providerUrl,
        string $purposePhrase,
        string $retentionPhrase,
        bool $required
    ): KnownTrackerInterface {
        return $this->generated->create([
            'pattern' => $pattern,
            'storageKind' => $kind,
            'categoryCode' => $categoryCode,
            'provider' => $provider,
            'providerUrl' => $providerUrl,
            'purposePhrase' => $purposePhrase,
            'retentionPhrase' => $retentionPhrase,
            'required' => $required,
        ]);
    }
}
