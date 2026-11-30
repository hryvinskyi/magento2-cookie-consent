<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Rules;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * The categories a blocking rule can wait for, as the Blocking rules page offers them
 *
 * Every category in the order the category list has, each as `{"code", "name", "essential"}`: the name is the one the
 * admin reads in the category list, the code when none is known. The page offers the categories that are not
 * essential, and shows the essential one for a rule that already waits for it.
 *
 * @phpstan-type CategoryOption array{code: string, name: string, essential: bool}
 */
class RuleCategories
{
    /**
     * @param CategoryRepositoryInterface $categories
     * @param OptionSourceInterface $categoryNames the categories as options, the code as the value
     */
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly OptionSourceInterface $categoryNames
    ) {
    }

    /**
     * Every category
     *
     * @return list<CategoryOption>
     */
    public function all(): array
    {
        $names = $this->names();
        $options = [];
        foreach ($this->categories->getList() as $category) {
            $options[] = [
                'code' => $category->getCode(),
                'name' => $names[$category->getCode()] ?? $category->getCode(),
                'essential' => $category->isEssential(),
            ];
        }

        return $options;
    }

    /**
     * The names by code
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
