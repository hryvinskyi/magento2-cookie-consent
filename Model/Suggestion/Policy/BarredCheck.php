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
 * Waits for an observation barred from automatic declaration: its automatic tracker was undone, or a person
 * ignored it once
 */
class BarredCheck implements PolicyCheckInterface
{
    /**
     * @inheritDoc
     */
    public function waitReason(
        ObservationInterface $observation,
        SuggestionInterface $suggestion,
        PolicyFacts $facts
    ): ?WaitReason {
        return $observation->isAutoBarred() ? WaitReason::Barred : null;
    }
}
