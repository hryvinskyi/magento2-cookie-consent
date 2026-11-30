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
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\PolicyFacts;
use Hryvinskyi\CookieConsent\Model\Suggestion\WaitReason;

/**
 * Waits when the proposed pattern is not the observed name itself, unless the catalogue proposed it
 *
 * A catalogue's pattern is knowledge; any other advisor's wildcard would move every name it matches into one
 * category without a person.
 */
class WildcardCheck implements PolicyCheckInterface
{
    /**
     * @inheritDoc
     */
    public function waitReason(
        ObservationInterface $observation,
        SuggestionInterface $suggestion,
        PolicyFacts $facts
    ): ?WaitReason {
        return $suggestion->getAdvisor() === TrackerInterface::ORIGIN_CATALOG
            || $suggestion->getPattern() === $observation->getName()
            ? null
            : WaitReason::Wildcard;
    }
}
