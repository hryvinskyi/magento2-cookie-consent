<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * A raise of the policy revision that cannot happen
 *
 * Carries a machine-readable reason and no text meant for a person: the delivery layer words it.
 *
 * @api
 */
class InvalidRevisionException extends \DomainException
{
    /**
     * @param InvalidRevisionReason $reason
     */
    public function __construct(private readonly InvalidRevisionReason $reason)
    {
        parent::__construct('The revision raise is refused: ' . $reason->value);
    }

    /**
     * Why the raise was refused
     *
     * @return InvalidRevisionReason
     */
    public function getReason(): InvalidRevisionReason
    {
        return $this->reason;
    }
}
