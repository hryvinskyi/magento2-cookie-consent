<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionException;

/**
 * Turns a visitor's decision into a consent state under a policy
 *
 * Accept-all grants every policy code; reject-all, withdraw and the privacy signal grant the essential code
 * only; a custom choice grants the chosen codes plus the essential one. Every method other than custom ignores
 * the chosen codes. The granted codes come in the policy's order, the method is kept as given and the state
 * carries the policy's revision.
 *
 * @api
 */
interface DecisionPolicyInterface
{
    /**
     * Decide; the consent id is checked first, then the time, then each chosen code in the order given
     *
     * @param PolicyInterface $policy
     * @param DecisionMethod $method
     * @param list<string> $chosenCodes duplicates are dropped
     * @param string $consentId a lower-case UUID v4
     * @param int $decidedAt ten digits of unix seconds
     * @return ConsentStateInterface
     * @throws InvalidDecisionException
     */
    public function decide(
        PolicyInterface $policy,
        DecisionMethod $method,
        array $chosenCodes,
        string $consentId,
        int $decidedAt
    ): ConsentStateInterface;
}
