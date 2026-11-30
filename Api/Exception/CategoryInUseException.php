<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * A delete of a category that declared trackers or stored blocking rules still name, with how many of each
 *
 * A category-rule refusal like any other, for the reason that something still uses the category, so a caller that
 * catches those catches this one too; it adds the counts, so the person is told what to move first. Carries no text
 * meant for a person: the delivery layer words it.
 *
 * @api
 */
class CategoryInUseException extends CategoryRuleException
{
    /**
     * @param int $trackerCount the declared trackers that name the category
     * @param int $ruleCount the stored blocking rules that name the category
     */
    public function __construct(private readonly int $trackerCount, private readonly int $ruleCount)
    {
        parent::__construct(CategoryRuleReason::InUse);
    }

    /**
     * How many declared trackers name the category
     *
     * @return int
     */
    public function getTrackerCount(): int
    {
        return $this->trackerCount;
    }

    /**
     * How many stored blocking rules name the category
     *
     * @return int
     */
    public function getRuleCount(): int
    {
        return $this->ruleCount;
    }
}
