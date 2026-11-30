<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion\Policy;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\PolicyFacts;
use Hryvinskyi\CookieConsent\Model\Suggestion\WaitReason;

/**
 * One condition of automatic declaration: wait for this reason, or go on
 *
 * A check reads the observation, the chosen suggestion and the facts the run handed in, and changes nothing.
 */
interface PolicyCheckInterface
{
    /**
     * The reason to wait; null to go on to the next check
     *
     * @param ObservationInterface $observation a waiting observation
     * @param SuggestionInterface $suggestion the suggestion the policy chose for it
     * @param PolicyFacts $facts
     * @return WaitReason|null
     */
    public function waitReason(
        ObservationInterface $observation,
        SuggestionInterface $suggestion,
        PolicyFacts $facts
    ): ?WaitReason;
}
