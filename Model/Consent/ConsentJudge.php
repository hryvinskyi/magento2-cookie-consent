<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Consent;

use Hryvinskyi\CookieConsent\Api\ConsentFactoryInterface;
use Hryvinskyi\CookieConsent\Api\ConsentJudgeInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;

/**
 * Judges a consent state; a code the policy does not hold is never allowed, its essential code always is
 */
class ConsentJudge implements ConsentJudgeInterface
{
    /**
     * @param ConsentFactoryInterface $consents
     */
    public function __construct(private readonly ConsentFactoryInterface $consents)
    {
    }

    /**
     * @inheritDoc
     */
    public function judge(
        PolicyInterface $policy,
        ConsentStateInterface $state,
        int $now,
        bool $privacySignal
    ): ConsentInterface {
        $id = $state->getId();
        $method = $state->getMethod();
        $decidedAt = $state->getDecidedAt();
        if ($id === null || $method === null || $decidedAt === null || !$policy->validates($state, $now)) {
            return $this->consents->undecided($this->beforeDecision($policy, $privacySignal));
        }

        $granted = [...$state->getGrantedCodes(), $policy->getEssentialCode()];
        $allowed = array_values(array_filter(
            $policy->getCodes(),
            static fn (string $code): bool => in_array($code, $granted, true)
        ));

        return $this->consents->decided($allowed, $id, $method, $decidedAt);
    }

    /**
     * What an undecided visitor is allowed
     *
     * @param PolicyInterface $policy
     * @param bool $privacySignal
     * @return list<string>
     */
    private function beforeDecision(PolicyInterface $policy, bool $privacySignal): array
    {
        if ($privacySignal || !$policy->getModel()->grantsBeforeDecision()) {
            return [$policy->getEssentialCode()];
        }

        return $policy->getCodes();
    }
}
