<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Model\ResourceModel\Rule as RuleResource;

/**
 * Counts the stored blocking rules per category in the rule table, grouped by the category code
 */
class RuleCategoryCounts implements RuleCountsInterface
{
    private const RULES = 'rules';

    /**
     * @param RuleResource $resource
     */
    public function __construct(private readonly RuleResource $resource)
    {
    }

    /**
     * @inheritDoc
     *
     * @throws \Magento\Framework\Exception\LocalizedException the rule table is not configured
     */
    public function countByCategory(): array
    {
        $connection = $this->resource->getConnection()
            ?: throw new \LogicException('The cookie consent rule table has no database connection.');
        $select = $connection->select()
            ->from($this->resource->getMainTable(), [BlockingRule::CATEGORY_CODE, self::RULES => 'COUNT(*)'])
            ->group(BlockingRule::CATEGORY_CODE);

        $counts = [];
        foreach ($connection->fetchAll($select) as $row) {
            $code = is_array($row) ? ($row[BlockingRule::CATEGORY_CODE] ?? null) : null;
            $count = is_array($row) ? ($row[self::RULES] ?? null) : null;
            if (is_string($code) && is_numeric($count)) {
                $counts[$code] = (int) $count;
            }
        }

        return $counts;
    }
}
