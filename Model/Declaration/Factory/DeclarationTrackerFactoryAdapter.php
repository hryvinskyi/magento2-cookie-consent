<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Declaration\Factory;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclarationTrackerInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationTrackerFactoryInterface;

/**
 * Delegates to the generated factory of the declaration tracker contract
 */
class DeclarationTrackerFactoryAdapter implements DeclarationTrackerFactoryInterface
{
    /**
     * @param DeclarationTrackerInterfaceFactory $generated
     */
    public function __construct(private readonly DeclarationTrackerInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        string $pattern,
        StorageKind $storageKind,
        string $provider,
        string $providerUrl,
        string $purpose,
        string $retention
    ): DeclarationTrackerInterface {
        return $this->generated->create([
            'pattern' => $pattern,
            'storageKind' => $storageKind,
            'provider' => $provider,
            'providerUrl' => $providerUrl,
            'purpose' => $purpose,
            'retention' => $retention,
        ]);
    }
}
