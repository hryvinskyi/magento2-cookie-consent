<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * A policy or a policy category that cannot exist
 *
 * Carries a machine-readable reason and no text meant for a person: the delivery layer words it.
 *
 * @api
 */
class InvalidPolicyException extends \DomainException
{
    /**
     * @param InvalidPolicyReason $reason
     */
    public function __construct(private readonly InvalidPolicyReason $reason)
    {
        parent::__construct('The policy is refused: ' . $reason->value);
    }

    /**
     * Why the policy was refused
     *
     * @return InvalidPolicyReason
     */
    public function getReason(): InvalidPolicyReason
    {
        return $this->reason;
    }
}
