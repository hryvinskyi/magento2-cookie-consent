<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionRepositoryInterface;
use Psr\Clock\ClockInterface;

/**
 * The suggestion policy's verdict for one waiting observation now, as a run starting this moment would reach it
 *
 * The facts are fresh, for today (UTC) on the module's clock, with nothing declared by this question. Nothing is
 * written.
 */
class VerdictExplainer
{
    /**
     * @param SuggestionRepositoryInterface $suggestions
     * @param SuggestionPolicy $policy
     * @param PolicyFactsFactoryInterface $facts
     * @param ClockInterface $clock
     */
    public function __construct(
        private readonly SuggestionRepositoryInterface $suggestions,
        private readonly SuggestionPolicy $policy,
        private readonly PolicyFactsFactoryInterface $facts,
        private readonly ClockInterface $clock
    ) {
    }

    /**
     * The verdict's code for the waiting observation
     *
     * @param ObservationInterface $observation
     * @return string
     */
    public function explain(ObservationInterface $observation): string
    {
        return $this->policy->decide(
            $observation,
            $this->suggestions->forObservation($observation->getId()),
            $this->facts->create(gmdate('Y-m-d', $this->clock->now()->getTimestamp()))
        )->getCode();
    }
}
