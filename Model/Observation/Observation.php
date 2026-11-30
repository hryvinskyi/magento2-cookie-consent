<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;

/**
 * An observation as one row of the observation table held it when it was read; it never changes
 */
class Observation implements ObservationInterface
{
    /**
     * @param int $id
     * @param StorageKind $storageKind
     * @param string $name
     * @param ObservationStatus $status
     * @param Evidence $evidence
     * @param int $daysSeen
     * @param string $firstSeenOn YYYY-MM-DD
     * @param string $lastSeenOn YYYY-MM-DD
     * @param string $path
     * @param string $initiator
     * @param int|null $trackerId
     * @param bool $autoBarred
     */
    public function __construct(
        private readonly int $id,
        private readonly StorageKind $storageKind,
        private readonly string $name,
        private readonly ObservationStatus $status,
        private readonly Evidence $evidence,
        private readonly int $daysSeen,
        private readonly string $firstSeenOn,
        private readonly string $lastSeenOn,
        private readonly string $path = '',
        private readonly string $initiator = '',
        private readonly ?int $trackerId = null,
        private readonly bool $autoBarred = false
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getId(): int
    {
        return $this->id;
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
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    public function getStatus(): ObservationStatus
    {
        return $this->status;
    }

    /**
     * @inheritDoc
     */
    public function getEvidence(): Evidence
    {
        return $this->evidence;
    }

    /**
     * @inheritDoc
     */
    public function getDaysSeen(): int
    {
        return $this->daysSeen;
    }

    /**
     * @inheritDoc
     */
    public function getFirstSeenOn(): string
    {
        return $this->firstSeenOn;
    }

    /**
     * @inheritDoc
     */
    public function getLastSeenOn(): string
    {
        return $this->lastSeenOn;
    }

    /**
     * @inheritDoc
     */
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * @inheritDoc
     */
    public function getInitiator(): string
    {
        return $this->initiator;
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
    public function isAutoBarred(): bool
    {
        return $this->autoBarred;
    }
}
