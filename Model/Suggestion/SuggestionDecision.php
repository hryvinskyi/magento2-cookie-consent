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
use Hryvinskyi\CookieConsent\Model\Suggestion\Verdict\VerdictActionInterface;

/**
 * Reads the observation's stored suggestions, asks the policy, and hands the verdict to the action of its kind
 *
 * The actions are the `actions` argument in di.xml, one for each kind of verdict; a kind without one fails loudly.
 */
class SuggestionDecision implements SuggestionDecisionInterface
{
    /**
     * @param SuggestionRepositoryInterface $suggestions
     * @param SuggestionPolicy $policy
     * @param array<string,VerdictActionInterface> $actions each verdict kind to what is done with it
     */
    public function __construct(
        private readonly SuggestionRepositoryInterface $suggestions,
        private readonly SuggestionPolicy $policy,
        private readonly array $actions
    ) {
    }

    /**
     * @inheritDoc
     */
    public function act(ObservationInterface $observation, PolicyFacts $facts): bool
    {
        $verdict = $this->policy->decide(
            $observation,
            $this->suggestions->forObservation($observation->getId()),
            $facts
        );
        $action = $this->actions[$verdict->getKind()]
            ?? throw new \LogicException('No action is registered for the verdict "' . $verdict->getKind() . '".');

        return $action->act($observation, $verdict, $facts);
    }
}
