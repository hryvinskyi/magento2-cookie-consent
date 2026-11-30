<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Consent;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\ConsentStateFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\DecisionPolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionReason;

/**
 * Decides in the order both languages share: the id, then the time, then each chosen code
 *
 * The consent state owns the rules on the id and the time, so the state is built first — from the policy's
 * codes only, which it always accepts — and a refusal of the choice is raised only once the state stands.
 */
class DecisionPolicy implements DecisionPolicyInterface
{
    /**
     * @param ConsentStateFactoryInterface $states
     * @param CategoryCodeGrammarInterface $grammar
     */
    public function __construct(
        private readonly ConsentStateFactoryInterface $states,
        private readonly CategoryCodeGrammarInterface $grammar
    ) {
    }

    /**
     * @inheritDoc
     */
    public function decide(
        PolicyInterface $policy,
        DecisionMethod $method,
        array $chosenCodes,
        string $consentId,
        int $decidedAt
    ): ConsentStateInterface {
        $chosen = $method->honoursChoice() ? $chosenCodes : [];
        $state = $this->states->decided(
            $consentId,
            $policy->getRevision(),
            $decidedAt,
            $method,
            $this->granted($policy, $method, $chosen)
        );

        $refusal = $this->refusalOf($policy, $chosen);
        if ($refusal !== null) {
            throw new InvalidDecisionException($refusal);
        }

        return $state;
    }

    /**
     * The policy codes the decision grants, in the policy's order
     *
     * @param PolicyInterface $policy
     * @param DecisionMethod $method
     * @param list<string> $chosen
     * @return list<string>
     */
    private function granted(PolicyInterface $policy, DecisionMethod $method, array $chosen): array
    {
        if ($method->grantsEveryCategory()) {
            return $policy->getCodes();
        }

        $wanted = [...$chosen, $policy->getEssentialCode()];

        return array_values(array_filter(
            $policy->getCodes(),
            static fn (string $code): bool => in_array($code, $wanted, true)
        ));
    }

    /**
     * Why the choice is refused: the first chosen code outside the grammar or the policy, in the order given
     *
     * @param PolicyInterface $policy
     * @param list<string> $chosen
     * @return InvalidDecisionReason|null
     */
    private function refusalOf(PolicyInterface $policy, array $chosen): ?InvalidDecisionReason
    {
        foreach ($chosen as $code) {
            if (!$this->grammar->isValid($code)) {
                return InvalidDecisionReason::InvalidCode;
            }
            if (!$policy->hasCode($code)) {
                return InvalidDecisionReason::UnknownCode;
            }
        }

        return null;
    }
}
