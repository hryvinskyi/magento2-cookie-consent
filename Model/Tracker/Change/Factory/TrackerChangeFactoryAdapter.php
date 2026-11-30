<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker\Change\Factory;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationChangesInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclarationChangesInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Model\Tracker\Change\TrackerChangeFactoryInterface;

/**
 * Delegates to the generated factories of the change contracts
 */
class TrackerChangeFactoryAdapter implements TrackerChangeFactoryInterface
{
    /**
     * @param TrackerChangeInterfaceFactory $changes
     * @param DeclarationChangesInterfaceFactory $sets
     */
    public function __construct(
        private readonly TrackerChangeInterfaceFactory $changes,
        private readonly DeclarationChangesInterfaceFactory $sets
    ) {
    }

    /**
     * @inheritDoc
     */
    public function change(
        ?int $trackerId,
        StorageKind $storageKind,
        string $pattern,
        TrackerChangeKind $change,
        \DateTimeImmutable $changedAt
    ): TrackerChangeInterface {
        return $this->changes->create([
            'trackerId' => $trackerId,
            'storageKind' => $storageKind,
            'pattern' => $pattern,
            'change' => $change,
            'changedAt' => $changedAt,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function set(int $revision, array $changes): DeclarationChangesInterface
    {
        return $this->sets->create(['revision' => $revision, 'changes' => $changes]);
    }
}
