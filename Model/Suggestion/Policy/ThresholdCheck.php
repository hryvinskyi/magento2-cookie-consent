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
 * Waits when the confidence is below the threshold
 *
 * Both are compared in thousandths, the precision a confidence is stored with: a confidence equal to the threshold
 * is enough, one thousandth less is not.
 */
class ThresholdCheck implements PolicyCheckInterface
{
    /**
     * @inheritDoc
     */
    public function waitReason(
        ObservationInterface $observation,
        SuggestionInterface $suggestion,
        PolicyFacts $facts
    ): ?WaitReason {
        return $this->thousandths($suggestion->getConfidence()) < $this->thousandths($facts->getThreshold())
            ? WaitReason::BelowThreshold
            : null;
    }

    /**
     * A confidence in whole thousandths
     *
     * @param float $confidence
     * @return int
     */
    private function thousandths(float $confidence): int
    {
        return (int) round($confidence * 1000);
    }
}
