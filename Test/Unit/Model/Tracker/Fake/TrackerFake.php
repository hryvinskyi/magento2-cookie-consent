<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerTextInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerText;

/**
 * A tracker held in memory, whose fixed fields a test may set as a hand-edited row would hold them
 *
 * Texts and the provider are kept exactly as given, untrimmed, so the rules see what a hand-built tracker could
 * hold; a text whose fields are both empty is not kept, as the real tracker does.
 */
class TrackerFake implements TrackerInterface
{
    /**
     * @var array<int, TrackerTextInterface>
     */
    private array $texts = [];

    public function __construct(
        public string $pattern = '_own',
        public StorageKind $kind = StorageKind::Cookie,
        public string $categoryCode = 'statistics',
        public string $provider = '',
        public string $providerUrl = '',
        public bool $required = false,
        public string $origin = TrackerInterface::ORIGIN_MANUAL,
        public ?float $confidence = null,
        public bool $reviewed = true,
        public string $purposePhrase = '',
        public string $retentionPhrase = '',
        public ?int $id = null,
        public string $source = TrackerInterface::SOURCE_HAND
    ) {
    }

    /**
     * Set the storage kind, as only a hand-edited row could
     */
    public function kindAs(StorageKind $kind): static
    {
        $this->kind = $kind;

        return $this;
    }

    /**
     * Set the origin, as only a hand-edited row could
     */
    public function originAs(string $origin): static
    {
        $this->origin = $origin;

        return $this;
    }

    /**
     * Set the required flag, as only a hand-edited row could
     */
    public function requiredAs(bool $required): static
    {
        $this->required = $required;

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPattern(): string
    {
        return $this->pattern;
    }

    public function setPattern(string $pattern): static
    {
        $this->pattern = $pattern;

        return $this;
    }

    public function getStorageKind(): StorageKind
    {
        return $this->kind;
    }

    public function getCategoryCode(): string
    {
        return $this->categoryCode;
    }

    public function setCategoryCode(string $categoryCode): static
    {
        $this->categoryCode = $categoryCode;

        return $this;
    }

    public function getProvider(): string
    {
        return $this->provider;
    }

    public function getProviderUrl(): string
    {
        return $this->providerUrl;
    }

    public function setProvider(string $name, string $url = ''): static
    {
        $this->provider = $name;
        $this->providerUrl = $url;

        return $this;
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    public function getOrigin(): string
    {
        return $this->origin;
    }

    public function getConfidence(): ?float
    {
        return $this->confidence;
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function isReviewed(): bool
    {
        return $this->reviewed;
    }

    public function markReviewed(): static
    {
        $this->reviewed = true;

        return $this;
    }

    public function getPurposePhrase(): string
    {
        return $this->purposePhrase;
    }

    public function getRetentionPhrase(): string
    {
        return $this->retentionPhrase;
    }

    public function getTexts(): array
    {
        return $this->texts;
    }

    public function getText(int $storeId): ?TrackerTextInterface
    {
        return $this->texts[$storeId] ?? null;
    }

    public function setText(int $storeId, string $purpose, string $retention): static
    {
        if ($purpose === '' && $retention === '') {
            return $this->removeText($storeId);
        }
        $this->texts[$storeId] = new TrackerText($storeId, $purpose, $retention);

        return $this;
    }

    public function removeText(int $storeId): static
    {
        unset($this->texts[$storeId]);

        return $this;
    }
}
