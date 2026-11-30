<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * A new order of the categories that cannot be taken
 *
 * Carries a machine-readable reason and no text meant for a person: the delivery layer words it. Nothing is stored
 * when an order is refused.
 *
 * @api
 */
class CategoryOrderException extends \DomainException
{
    /**
     * @param CategoryOrderReason $reason
     */
    public function __construct(private readonly CategoryOrderReason $reason)
    {
        parent::__construct('The category order is refused: ' . $reason->value);
    }

    /**
     * Why the order was refused
     *
     * @return CategoryOrderReason
     */
    public function getReason(): CategoryOrderReason
    {
        return $this->reason;
    }
}
