<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion\Verdict;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\PolicyFacts;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionVerdict;

/**
 * What the advising run does with one kind of verdict
 *
 * One action for each kind, in the `actions` argument of SuggestionDecision, keyed by the kind.
 */
interface VerdictActionInterface
{
    /**
     * Act on the verdict for the observation
     *
     * @param ObservationInterface $observation a waiting observation
     * @param SuggestionVerdict $verdict of the kind the action is registered for
     * @param PolicyFacts $facts the run's facts, told of a declaration made
     * @return bool whether a tracker was declared
     */
    public function act(ObservationInterface $observation, SuggestionVerdict $verdict, PolicyFacts $facts): bool;
}
