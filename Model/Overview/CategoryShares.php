<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Overview;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryShareInterface;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * The share of the decisions with a choice that allowed each active optional category
 *
 * The categories are listed as the category list orders them, by sort order then code; the essential one and the
 * inactive ones are left out. A category is named as the settings name it to the person reading — the option
 * source of the categories owns that wording.
 *
 * The grants are read from the statistics, which count the grants of the decisions with a choice only — the same
 * decisions the share is counted against — so a withdrawal or a privacy signal moves no share.
 */
class CategoryShares
{
    /**
     * @param CategoryRepositoryInterface $categories
     * @param OptionSourceInterface $categoryNames the categories as options, the code as the value
     * @param ChoiceShares $shares
     * @param OverviewValueFactoryInterface $values
     */
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly OptionSourceInterface $categoryNames,
        private readonly ChoiceShares $shares,
        private readonly OverviewValueFactoryInterface $values
    ) {
    }

    /**
     * The shares of the period
     *
     * @param array<string,int> $grants category code → decisions that granted it
     * @param int $base the decisions with a choice
     * @return list<CategoryShareInterface>
     */
    public function of(array $grants, int $base): array
    {
        $names = $this->names();
        $shares = [];
        foreach ($this->categories->getList() as $category) {
            if (!$category->isActive() || $category->isEssential()) {
                continue;
            }
            $code = $category->getCode();
            $granted = $grants[$code] ?? 0;
            $shares[] = $this->values->categoryShare(
                $code,
                $names[$code] ?? $code,
                $granted,
                $this->shares->share($granted, $base)
            );
        }

        return $shares;
    }

    /**
     * Each category's name for the person reading, by code
     *
     * @return array<string, string>
     */
    private function names(): array
    {
        $names = [];
        foreach ($this->categoryNames->toOptionArray() as $option) {
            if (!is_array($option)) {
                continue;
            }
            $code = $option['value'] ?? null;
            $label = $option['label'] ?? null;
            if (is_string($code) && (is_string($label) || $label instanceof \Stringable) && (string) $label !== '') {
                $names[$code] = (string) $label;
            }
        }

        return $names;
    }
}
