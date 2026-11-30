<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ConsentInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;

/**
 * Creates consents; no call describes an undecided consent that has an id, a method or a time
 *
 * @api
 */
interface ConsentFactoryInterface
{
    /**
     * A consent without a decision
     *
     * @param list<string> $allowedCodes in the policy's order
     * @return ConsentInterface
     */
    public function undecided(array $allowedCodes): ConsentInterface;

    /**
     * A decided consent
     *
     * @param list<string> $allowedCodes in the policy's order
     * @param string $id
     * @param DecisionMethod $method
     * @param int $decidedAt unix seconds
     * @return ConsentInterface
     */
    public function decided(array $allowedCodes, string $id, DecisionMethod $method, int $decidedAt): ConsentInterface;
}
