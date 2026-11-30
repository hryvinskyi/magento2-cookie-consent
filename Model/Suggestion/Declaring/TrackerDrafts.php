<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion\Declaring;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;

/**
 * The draft for a suggestion's advisor: the catalogue's suggestions become catalogue trackers, every other advisor's
 * a proposed tracker in that advisor's name
 */
class TrackerDrafts implements TrackerDraftInterface
{
    /**
     * @param CatalogueTrackerDraft $catalogue
     * @param ProposedTrackerDraft $proposed
     */
    public function __construct(
        private readonly CatalogueTrackerDraft $catalogue,
        private readonly ProposedTrackerDraft $proposed
    ) {
    }

    /**
     * @inheritDoc
     */
    public function draft(
        ObservationInterface $observation,
        SuggestionInterface $suggestion,
        bool $reviewed
    ): TrackerInterface {
        $byAdvisor = [TrackerInterface::ORIGIN_CATALOG => $this->catalogue];

        return ($byAdvisor[$suggestion->getAdvisor()] ?? $this->proposed)->draft($observation, $suggestion, $reviewed);
    }
}
