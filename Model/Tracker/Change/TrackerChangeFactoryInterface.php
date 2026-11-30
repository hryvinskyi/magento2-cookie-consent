<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker\Change;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationChangesInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;

/**
 * Creates the net changes of trackers and the set of them made under one revision
 */
interface TrackerChangeFactoryInterface
{
    /**
     * One tracker's net change
     *
     * @param int|null $trackerId null exactly for a removed tracker
     * @param StorageKind $storageKind
     * @param string $pattern
     * @param TrackerChangeKind $change
     * @param \DateTimeImmutable $changedAt
     * @return TrackerChangeInterface
     * @throws \InvalidArgumentException
     */
    public function change(
        ?int $trackerId,
        StorageKind $storageKind,
        string $pattern,
        TrackerChangeKind $change,
        \DateTimeImmutable $changedAt
    ): TrackerChangeInterface;

    /**
     * The net changes made under one revision
     *
     * @param int $revision
     * @param list<TrackerChangeInterface> $changes
     * @return DeclarationChangesInterface
     * @throws \InvalidArgumentException
     */
    public function set(int $revision, array $changes): DeclarationChangesInterface;
}
