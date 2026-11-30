<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationChangesInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Model\Tracker\Change\ChangeSet;
use Hryvinskyi\CookieConsent\Model\Tracker\Change\TrackerChange;
use Hryvinskyi\CookieConsent\Model\Tracker\Change\TrackerChangeFactoryInterface;

/**
 * Builds the real change values, as the container would
 */
class TrackerChangeFactoryFake implements TrackerChangeFactoryInterface
{
    public function change(
        ?int $trackerId,
        StorageKind $storageKind,
        string $pattern,
        TrackerChangeKind $change,
        \DateTimeImmutable $changedAt
    ): TrackerChangeInterface {
        return new TrackerChange($trackerId, $storageKind, $pattern, $change, $changedAt);
    }

    public function set(int $revision, array $changes): DeclarationChangesInterface
    {
        return new ChangeSet($revision, $changes);
    }
}
