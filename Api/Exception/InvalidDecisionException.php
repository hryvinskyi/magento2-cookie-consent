<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * A decision, a consent state or a consent that cannot exist
 *
 * Carries a machine-readable reason and no text meant for a person: the delivery layer words it.
 *
 * @api
 */
class InvalidDecisionException extends \DomainException
{
    /**
     * @param InvalidDecisionReason $reason
     */
    public function __construct(private readonly InvalidDecisionReason $reason)
    {
        parent::__construct('The decision is refused: ' . $reason->value);
    }

    /**
     * Why the decision was refused
     *
     * @return InvalidDecisionReason
     */
    public function getReason(): InvalidDecisionReason
    {
        return $this->reason;
    }
}
