<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Native;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * The categories a visitor may refuse, as options of a setting, each stored by its code
 *
 * The labels are those of the full category list the setting source is given; the essential category, which is
 * never refused and so never worth requiring, is left out.
 */
class NonEssentialCategories implements OptionSourceInterface
{
    /**
     * @param OptionSourceInterface $categories every category as an option, its code as the value
     * @param CategoryRepositoryInterface $repository
     */
    public function __construct(
        private readonly OptionSourceInterface $categories,
        private readonly CategoryRepositoryInterface $repository
    ) {
    }

    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $essential = [];
        foreach ($this->repository->getList() as $category) {
            if ($category->isEssential()) {
                $essential[] = $category->getCode();
            }
        }

        $options = [];
        foreach ($this->categories->toOptionArray() as $option) {
            $value = is_array($option) ? ($option['value'] ?? null) : null;
            $label = is_array($option) ? ($option['label'] ?? '') : '';
            if (!is_string($value) || in_array($value, $essential, true)) {
                continue;
            }
            $named = is_string($label) || $label instanceof \Stringable;
            $options[] = ['value' => $value, 'label' => $named ? (string) $label : $value];
        }

        return $options;
    }
}
