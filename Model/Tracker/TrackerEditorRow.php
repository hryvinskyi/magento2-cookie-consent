<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerEditorRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerTextInterface;

/**
 * One tracker as the declaration editor lists it
 *
 * A row never carries a removal: a removed tracker is not listed. A text is needed exactly when the store view has
 * none of its own, which covers a tracker with no purpose at all.
 */
class TrackerEditorRow implements TrackerEditorRowInterface
{
    /**
     * @param int $id
     * @param string $pattern
     * @param StorageKind $storageKind
     * @param string $categoryCode
     * @param string $provider
     * @param string $providerUrl
     * @param bool $required
     * @param string $origin
     * @param float|null $confidence
     * @param bool $reviewed
     * @param string $source
     * @param \DateTimeImmutable $createdAt
     * @param string $purposePhrase
     * @param string $retentionPhrase
     * @param bool $ownText
     * @param bool $followsLifetime
     * @param TrackerTextInterface|null $defaultText
     * @param TrackerTextInterface|null $storeText
     * @param TrackerChangeKind|null $change
     * @throws \InvalidArgumentException a removal
     */
    public function __construct(
        private readonly int $id,
        private readonly string $pattern,
        private readonly StorageKind $storageKind,
        private readonly string $categoryCode,
        private readonly string $provider,
        private readonly string $providerUrl,
        private readonly bool $required,
        private readonly string $origin,
        private readonly ?float $confidence,
        private readonly bool $reviewed,
        private readonly string $source,
        private readonly \DateTimeImmutable $createdAt,
        private readonly string $purposePhrase,
        private readonly string $retentionPhrase,
        private readonly bool $ownText,
        private readonly bool $followsLifetime,
        private readonly ?TrackerTextInterface $defaultText = null,
        private readonly ?TrackerTextInterface $storeText = null,
        private readonly ?TrackerChangeKind $change = null
    ) {
        if ($change === TrackerChangeKind::Removed) {
            throw new \InvalidArgumentException('A listed tracker exists, so it cannot be marked removed.');
        }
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
    public function getPattern(): string
    {
        return $this->pattern;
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
    public function getCategoryCode(): string
    {
        return $this->categoryCode;
    }

    /**
     * @inheritDoc
     */
    public function getProvider(): string
    {
        return $this->provider;
    }

    /**
     * @inheritDoc
     */
    public function getProviderUrl(): string
    {
        return $this->providerUrl;
    }

    /**
     * @inheritDoc
     */
    public function isRequired(): bool
    {
        return $this->required;
    }

    /**
     * @inheritDoc
     */
    public function getOrigin(): string
    {
        return $this->origin;
    }

    /**
     * @inheritDoc
     */
    public function getConfidence(): ?float
    {
        return $this->confidence;
    }

    /**
     * @inheritDoc
     */
    public function isReviewed(): bool
    {
        return $this->reviewed;
    }

    /**
     * @inheritDoc
     */
    public function getSource(): string
    {
        return $this->source;
    }

    /**
     * @inheritDoc
     */
    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @inheritDoc
     */
    public function getDefaultText(): ?TrackerTextInterface
    {
        return $this->defaultText;
    }

    /**
     * @inheritDoc
     */
    public function getPurposePhrase(): string
    {
        return $this->purposePhrase;
    }

    /**
     * @inheritDoc
     */
    public function getRetentionPhrase(): string
    {
        return $this->retentionPhrase;
    }

    /**
     * @inheritDoc
     */
    public function getStoreText(): ?TrackerTextInterface
    {
        return $this->storeText;
    }

    /**
     * @inheritDoc
     */
    public function hasOwnText(): bool
    {
        return $this->ownText;
    }

    /**
     * @inheritDoc
     */
    public function needsText(): bool
    {
        return !$this->ownText;
    }

    /**
     * @inheritDoc
     */
    public function getChange(): ?TrackerChangeKind
    {
        return $this->change;
    }

    /**
     * @inheritDoc
     */
    public function retentionFollowsLifetime(): bool
    {
        return $this->followsLifetime;
    }
}
