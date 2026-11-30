<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * A person's act on an observation that the inbox refuses
 *
 * Carries a machine-readable reason and no text meant for a person, and never the observed name: the delivery
 * layer words it.
 *
 * @api
 */
class ObservationRuleException extends \DomainException
{
    /**
     * @param ObservationRuleReason $reason
     * @param \Throwable|null $previous
     */
    public function __construct(private readonly ObservationRuleReason $reason, ?\Throwable $previous = null)
    {
        parent::__construct('The observation change is refused: ' . $reason->value, 0, $previous);
    }

    /**
     * Why the act was refused
     *
     * @return ObservationRuleReason
     */
    public function getReason(): ObservationRuleReason
    {
        return $this->reason;
    }
}
