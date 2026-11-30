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
 * A catalogue's suggestion becomes a catalogue tracker, worded by phrases
 *
 * The catalogue's purpose and retention are its untranslated source phrases, so they stay phrases on the tracker
 * and every store translates them; they are never written as default text.
 */
class CatalogueTrackerDraft implements TrackerDraftInterface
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
        return $this->trackers->known(
            $suggestion->getPattern(),
            $observation->getStorageKind(),
            $suggestion->getCategoryCode(),
            $suggestion->getProvider(),
            $suggestion->getProviderUrl(),
            $suggestion->getPurpose(),
            $suggestion->getRetention(),
            false,
            $reviewed
        );
    }
}
