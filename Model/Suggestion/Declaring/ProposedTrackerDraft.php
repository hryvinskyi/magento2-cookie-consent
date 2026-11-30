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
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;

/**
 * An advisor's suggestion becomes a proposed tracker: the advisor's code is its origin, the confidence its own,
 * and the purpose and retention its default text
 */
class ProposedTrackerDraft implements TrackerDraftInterface
{
    /**
     * @param TrackerFactoryInterface $trackers
     */
    public function __construct(private readonly TrackerFactoryInterface $trackers)
    {
    }

    /**
     * @inheritDoc
     */
    public function draft(
        ObservationInterface $observation,
        SuggestionInterface $suggestion,
        bool $reviewed
    ): TrackerInterface {
        return $this->trackers->proposed(
            $suggestion->getPattern(),
            $observation->getStorageKind(),
            $suggestion->getCategoryCode(),
            $suggestion->getProvider(),
            $suggestion->getProviderUrl(),
            $suggestion->getPurpose(),
            $suggestion->getRetention(),
            $suggestion->getAdvisor(),
            $suggestion->getConfidence(),
            $reviewed
        );
    }
}
