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
 * Turns a suggestion into the unsaved tracker it declares, through the tracker factory, with its origin
 */
interface TrackerDraftInterface
{
    /**
     * The tracker the suggestion declares for the observation's storage kind; not required, nothing checked yet
     *
     * @param ObservationInterface $observation
     * @param SuggestionInterface $suggestion
     * @param bool $reviewed true when a person accepted it, false when it is declared without one
     * @return TrackerInterface
     */
    public function draft(
        ObservationInterface $observation,
        SuggestionInterface $suggestion,
        bool $reviewed
    ): TrackerInterface;
}
