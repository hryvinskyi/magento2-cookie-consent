<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

/**
 * A category the wizard's save names that cannot be edited, before any category rule is asked
 *
 * Carries the category's code as sent and a machine-readable reason; the step words it.
 */
class CategoryEditRefusedException extends \DomainException
{
    /**
     * The save edits a category that is not stored, and does not mark it new
     */
    public const REASON_UNKNOWN_CATEGORY = 'unknown_category';

    /**
     * @param string $categoryCode
     * @param string $reason
     */
    public function __construct(private readonly string $categoryCode, private readonly string $reason)
    {
        parent::__construct(sprintf('The category "%s" cannot be edited: %s.', $categoryCode, $reason));
    }

    /**
     * The code of the category refused, as sent
     *
     * @return string
     */
    public function getCategoryCode(): string
    {
        return $this->categoryCode;
    }

    /**
     * Why the category was refused
     *
     * @return string
     */
    public function getReason(): string
    {
        return $this->reason;
    }
}
