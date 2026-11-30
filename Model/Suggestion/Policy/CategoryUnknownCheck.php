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
 * Waits when the proposed category code is not an active category
 */
class CategoryUnknownCheck implements PolicyCheckInterface
{
    /**
     * @inheritDoc
     */
    public function waitReason(
        ObservationInterface $observation,
        SuggestionInterface $suggestion,
        PolicyFacts $facts
    ): ?WaitReason {
        return $facts->isActiveCategory($suggestion->getCategoryCode()) ? null : WaitReason::CategoryUnknown;
    }
}
