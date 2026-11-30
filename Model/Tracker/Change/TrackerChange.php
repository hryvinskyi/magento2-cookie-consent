<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker\Change;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;

/**
 * The net change of one tracker; a removed tracker carries no id and every other one carries its id
 */
class TrackerChange implements TrackerChangeInterface
{
    /**
     * @param int|null $trackerId
     * @param StorageKind $storageKind
     * @param string $pattern
     * @param TrackerChangeKind $change
     * @param \DateTimeImmutable $changedAt
     * @throws \InvalidArgumentException a removed tracker with an id, or another change without one
     */
    public function __construct(
        private readonly ?int $trackerId,
        private readonly StorageKind $storageKind,
        private readonly string $pattern,
        private readonly TrackerChangeKind $change,
        private readonly \DateTimeImmutable $changedAt
    ) {
        if (($change === TrackerChangeKind::Removed) !== ($trackerId === null)) {
            throw new \InvalidArgumentException(
                'A removed tracker carries no id, and an added or edited one carries its id.'
            );
        }
    }

    /**
     * @inheritDoc
     */
    public function getTrackerId(): ?int
    {
        return $this->trackerId;
    }

    /**
     * @inheritDoc
     */
    public function getStorageKind(): StorageKind
    {
        return $this->storageKind;
    }

    /**
     * @inheritDoc
     */
    public function getPattern(): string
    {
        return $this->pattern;
    }

    /**
     * @inheritDoc
     */
    public function getChange(): TrackerChangeKind
    {
        return $this->change;
    }

    /**
     * @inheritDoc
     */
    public function getChangedAt(): \DateTimeImmutable
    {
        return $this->changedAt;
    }
}
