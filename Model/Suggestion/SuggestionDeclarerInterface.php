<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\SuggestionReviewException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Magento\Framework\Exception\CouldNotSaveException;

/**
 * Declares a suggestion as a tracker: one transaction per observation
 *
 * The tracker is created through the tracker factory and saved through the tracker repository, so every tracker
 * rule applies; the observation becomes declared with the tracker's id only while it is still waiting, which the
 * database decides by the row it changes, so two runs that reach one observation together declare it once. Either
 * both are stored or neither is.
 */
interface SuggestionDeclarerInterface
{
    /**
     * Declare without a person: the tracker is not reviewed, and the day is stamped on the suggestion
     *
     * A refusal of the tracker rules (the pattern was taken a moment ago, the category vanished) or an observation
     * that stopped waiting is a skip: everything is rolled back, it is logged without the name, and null is
     * returned.
     *
     * @param ObservationInterface $observation a waiting observation
     * @param SuggestionInterface $suggestion
     * @param string $day the UTC day, YYYY-MM-DD
     * @return TrackerInterface|null the tracker as stored; null for a skip
     * @throws CouldNotSaveException
     */
    public function declareAutomatically(
        ObservationInterface $observation,
        SuggestionInterface $suggestion,
        string $day
    ): ?TrackerInterface;

    /**
     * Declare for a person who accepted the suggestion: the tracker is reviewed
     *
     * @param ObservationInterface $observation a waiting observation
     * @param SuggestionInterface $suggestion
     * @return TrackerInterface the tracker as stored
     * @throws SuggestionReviewException SuggestionReviewReason::NotWaiting: the observation stopped waiting
     * @throws TrackerRuleException
     * @throws CouldNotSaveException
     */
    public function accept(ObservationInterface $observation, SuggestionInterface $suggestion): TrackerInterface;
}
