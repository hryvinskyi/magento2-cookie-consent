<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Listing;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Api\Data\SightingPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;

/**
 * One row of the inbox, as the list assembled it
 *
 * A declaration counts as automatic exactly when an advisor is named for it.
 */
class ObservationListRow implements ObservationListRowInterface
{
    /**
     * @param ObservationInterface $observation
     * @param ObservationState $flag
     * @param int $sightings
     * @param float $share
     * @param ShareBasis $shareBasis
     * @param list<SightingPageInterface> $pages
     * @param list<int> $storeIds
     * @param bool $otherSuggestions
     * @param string $decidedBy
     * @param string $trackerPattern
     * @param string $trackerCategoryCode
     * @param string $trackerProvider
     * @param bool $trackerReviewed
     * @param string $automaticAdvisor
     * @param int|null $decidedAt
     * @param float|null $automaticConfidence
     * @param SuggestionInterface|null $catalogueSuggestion
     */
    public function __construct(
        private readonly ObservationInterface $observation,
        private readonly ObservationState $flag = ObservationState::Unknown,
        private readonly int $sightings = 0,
        private readonly float $share = 0.0,
        private readonly ShareBasis $shareBasis = ShareBasis::Reports,
        private readonly array $pages = [],
        private readonly array $storeIds = [],
        private readonly bool $otherSuggestions = false,
        private readonly string $decidedBy = '',
        private readonly string $trackerPattern = '',
        private readonly string $trackerCategoryCode = '',
        private readonly string $trackerProvider = '',
        private readonly bool $trackerReviewed = false,
        private readonly string $automaticAdvisor = '',
        private readonly ?int $decidedAt = null,
        private readonly ?float $automaticConfidence = null,
        private readonly ?SuggestionInterface $catalogueSuggestion = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getObservation(): ObservationInterface
    {
        return $this->observation;
    }

    /**
     * @inheritDoc
     */
    public function getFlag(): ObservationState
    {
        return $this->flag;
    }

    /**
     * @inheritDoc
     */
    public function getSightings(): int
    {
        return $this->sightings;
    }

    /**
     * @inheritDoc
     */
    public function getShare(): float
    {
        return $this->share;
    }

    /**
     * @inheritDoc
     */
    public function getShareBasis(): ShareBasis
    {
        return $this->shareBasis;
    }

    /**
     * @inheritDoc
     */
    public function getPages(): array
    {
        return $this->pages;
    }

    /**
     * @inheritDoc
     */
    public function getStoreIds(): array
    {
        return $this->storeIds;
    }

    /**
     * @inheritDoc
     */
    public function getCatalogueSuggestion(): ?SuggestionInterface
    {
        return $this->catalogueSuggestion;
    }

    /**
     * @inheritDoc
     */
    public function hasOtherSuggestions(): bool
    {
        return $this->otherSuggestions;
    }

    /**
     * @inheritDoc
     */
    public function getDecidedAt(): ?int
    {
        return $this->decidedAt;
    }

    /**
     * @inheritDoc
     */
    public function getDecidedBy(): string
    {
        return $this->decidedBy;
    }

    /**
     * @inheritDoc
     */
    public function getTrackerPattern(): string
    {
        return $this->trackerPattern;
    }

    /**
     * @inheritDoc
     */
    public function getTrackerCategoryCode(): string
    {
        return $this->trackerCategoryCode;
    }

    /**
     * @inheritDoc
     */
    public function getTrackerProvider(): string
    {
        return $this->trackerProvider;
    }

    /**
     * @inheritDoc
     */
    public function isTrackerReviewed(): bool
    {
        return $this->trackerReviewed;
    }

    /**
     * @inheritDoc
     */
    public function isDeclaredAutomatically(): bool
    {
        return $this->automaticAdvisor !== '';
    }

    /**
     * @inheritDoc
     */
    public function getAutomaticAdvisor(): string
    {
        return $this->automaticAdvisor;
    }

    /**
     * @inheritDoc
     */
    public function getAutomaticConfidence(): ?float
    {
        return $this->automaticConfidence;
    }
}
