<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker\Factory;

use Hryvinskyi\CookieConsent\Api\Data\DeclaredTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclaredTrackerInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerPatternInterface;
use Hryvinskyi\CookieConsent\Api\DeclaredTrackerFactoryInterface;

/**
 * Delegates to the generated factory of the declared tracker contract
 */
class DeclaredTrackerFactoryAdapter implements DeclaredTrackerFactoryInterface
{
    /**
     * @param DeclaredTrackerInterfaceFactory $generated
     */
    public function __construct(private readonly DeclaredTrackerInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        TrackerPatternInterface $pattern,
        StorageKind $kind,
        string $categoryCode,
        bool $required = false
    ): DeclaredTrackerInterface {
        return $this->generated->create([
            'pattern' => $pattern,
            'storageKind' => $kind,
            'categoryCode' => $categoryCode,
            'required' => $required,
        ]);
    }
}
