<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\CategoryUsageInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Rule as RuleResource;

/**
 * A category that a stored blocking rule names, active or not, is in use and is not deleted
 *
 * Rules other modules contribute are not stored and do not count: a rule set leaves out a rule whose category is
 * gone.
 */
class RuleCategoryUsage implements CategoryUsageInterface
{
    /**
     * @param RuleResource $resource
     */
    public function __construct(private readonly RuleResource $resource)
    {
    }

    /**
     * @inheritDoc
     */
    public function isUsed(string $categoryCode): bool
    {
        return $this->resource->isCategoryNamed($categoryCode);
    }
}
