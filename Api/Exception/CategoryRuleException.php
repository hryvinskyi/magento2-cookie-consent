<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * A save or a delete of a category that the category rules refuse
 *
 * Carries a machine-readable reason and no text meant for a person: the delivery layer words it.
 *
 * @api
 */
class CategoryRuleException extends \DomainException
{
    /**
     * @param CategoryRuleReason $reason
     */
    public function __construct(private readonly CategoryRuleReason $reason)
    {
        parent::__construct('The category change is refused: ' . $reason->value);
    }

    /**
     * Why the change was refused
     *
     * @return CategoryRuleReason
     */
    public function getReason(): CategoryRuleReason
    {
        return $this->reason;
    }
}
