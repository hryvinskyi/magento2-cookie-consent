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
 * Waits when this run already declared as many trackers as one run may; a cap of 0 declares none
 */
class RunCapCheck implements PolicyCheckInterface
{
    /**
     * @inheritDoc
     */
    public function waitReason(
        ObservationInterface $observation,
        SuggestionInterface $suggestion,
        PolicyFacts $facts
    ): ?WaitReason {
        return $facts->getDeclaredThisRun() >= $facts->getRunCap() ? WaitReason::RunCap : null;
    }
}
