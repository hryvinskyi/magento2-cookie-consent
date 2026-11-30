<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * A tracker pattern, a rule pattern or a declaration built on one that cannot exist
 *
 * Carries a machine-readable reason and no text meant for a person: the delivery layer words it.
 *
 * @api
 */
class InvalidPatternException extends \DomainException
{
    /**
     * @param InvalidPatternReason $reason
     */
    public function __construct(private readonly InvalidPatternReason $reason)
    {
        parent::__construct('The pattern is refused: ' . $reason->value);
    }

    /**
     * Why the pattern was refused
     *
     * @return InvalidPatternReason
     */
    public function getReason(): InvalidPatternReason
    {
        return $this->reason;
    }
}
