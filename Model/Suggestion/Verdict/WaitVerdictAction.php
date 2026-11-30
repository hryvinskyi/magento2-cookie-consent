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
 * Leaves the observation waiting for a person; nothing is written
 */
class WaitVerdictAction implements VerdictActionInterface
{
    /**
     * @inheritDoc
     */
    public function act(ObservationInterface $observation, SuggestionVerdict $verdict, PolicyFacts $facts): bool
    {
        return false;
    }
}
