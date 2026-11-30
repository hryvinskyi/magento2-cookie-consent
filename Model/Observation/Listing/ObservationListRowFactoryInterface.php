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
 * Creates rows of the inbox
 */
interface ObservationListRowFactoryInterface
{
    /**
     * A row
     *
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
     * @param string $automaticAdvisor empty unless declared automatically
     * @param int|null $decidedAt
     * @param float|null $automaticConfidence
     * @param SuggestionInterface|null $catalogueSuggestion
     * @return ObservationListRowInterface
     */
    public function create(
        ObservationInterface $observation,
        ObservationState $flag,
        int $sightings,
        float $share,
        ShareBasis $shareBasis,
        array $pages,
        array $storeIds,
        bool $otherSuggestions,
        string $decidedBy,
        string $trackerPattern,
        string $trackerCategoryCode,
        string $trackerProvider,
        bool $trackerReviewed,
        string $automaticAdvisor,
        ?int $decidedAt,
        ?float $automaticConfidence,
        ?SuggestionInterface $catalogueSuggestion
    ): ObservationListRowInterface;
}
