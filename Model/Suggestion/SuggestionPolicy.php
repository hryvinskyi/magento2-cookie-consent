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
use Hryvinskyi\CookieConsent\Model\Suggestion\Policy\PolicyChecks;

/**
 * What happens to a waiting observation's suggestions: it waits for a person, it is closed, or one of them is
 * declared without a person
 *
 * In this order, the first that applies decides: a declared tracker that already matches the name closes the
 * observation; with no suggestion it waits; otherwise one suggestion is chosen — the catalogue's when there is one,
 * else the highest confidence, ties going to the advisor code first in alphabetical order — and it must pass every
 * check of PolicyChecks in their order, or wait for the first one's reason. A suggestion that passes them all is
 * declared.
 *
 * Plain rules: no clock, no storage. What the store knows comes in through the facts.
 */
class SuggestionPolicy
{
    /**
     * @param PolicyChecks $checks
     * @param SuggestionVerdictFactoryInterface $verdicts
     */
    public function __construct(
        private readonly PolicyChecks $checks,
        private readonly SuggestionVerdictFactoryInterface $verdicts
    ) {
    }

    /**
     * The verdict for one waiting observation
     *
     * @param ObservationInterface $observation
     * @param list<SuggestionInterface> $suggestions what the advisors stored for it, in any order
     * @param PolicyFacts $facts
     * @return SuggestionVerdict
     */
    public function decide(ObservationInterface $observation, array $suggestions, PolicyFacts $facts): SuggestionVerdict
    {
        if ($facts->isTracked($observation)) {
            return $this->verdicts->close();
        }

        $chosen = $this->choose($suggestions);
        if ($chosen === null) {
            return $this->verdicts->wait(WaitReason::NoSuggestion);
        }

        foreach ($this->checks->inOrder() as $check) {
            $reason = $check->waitReason($observation, $chosen, $facts);
            if ($reason !== null) {
                return $this->verdicts->wait($reason);
            }
        }

        return $this->verdicts->declareSuggestion($chosen);
    }

    /**
     * The suggestion the observation would be declared as; null for none
     *
     * @param list<SuggestionInterface> $suggestions
     * @return SuggestionInterface|null
     */
    private function choose(array $suggestions): ?SuggestionInterface
    {
        usort($suggestions, $this->better(...));

        return $suggestions[0] ?? null;
    }

    /**
     * Orders the catalogue's suggestion first, then the higher confidence, then the advisor's code
     *
     * @param SuggestionInterface $one
     * @param SuggestionInterface $other
     * @return int
     */
    private function better(SuggestionInterface $one, SuggestionInterface $other): int
    {
        return [$other->getAdvisor() === TrackerInterface::ORIGIN_CATALOG, $other->getConfidence(), $one->getAdvisor()]
            <=> [$one->getAdvisor() === TrackerInterface::ORIGIN_CATALOG, $one->getConfidence(), $other->getAdvisor()];
    }
}
