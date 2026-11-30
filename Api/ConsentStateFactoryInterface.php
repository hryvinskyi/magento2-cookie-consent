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
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionException;

/**
 * Creates consent states
 *
 * @api
 */
interface ConsentStateFactoryInterface
{
    /**
     * A state without a decision
     *
     * @return ConsentStateInterface
     */
    public function undecided(): ConsentStateInterface;

    /**
     * A decided state
     *
     * @param string $id a lower-case UUID v4
     * @param int $revision 1 to 999 999 999
     * @param int $decidedAt ten digits of unix seconds
     * @param DecisionMethod $method
     * @param list<string> $grantedCodes one to 32 distinct category codes
     * @return ConsentStateInterface
     * @throws InvalidDecisionException
     */
    public function decided(
        string $id,
        int $revision,
        int $decidedAt,
        DecisionMethod $method,
        array $grantedCodes
    ): ConsentStateInterface;
}
