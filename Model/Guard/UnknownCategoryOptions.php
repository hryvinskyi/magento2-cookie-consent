<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Guard;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * The categories an undeclared cookie may be treated as, as options of a setting, each stored by its code
 *
 * The first option stores nothing: the guard then treats an undeclared cookie as the store's last active category.
 * The others are the full category list the setting source is given, labels included.
 */
class UnknownCategoryOptions implements OptionSourceInterface
{
    /**
     * @param OptionSourceInterface $categories every category as an option, its code as the value
     */
    public function __construct(private readonly OptionSourceInterface $categories)
    {
    }

    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $options = [['value' => '', 'label' => (string) __('The last active category (most restrictive)')]];
        foreach ($this->categories->toOptionArray() as $option) {
            $value = is_array($option) ? ($option['value'] ?? null) : null;
            $label = is_array($option) ? ($option['label'] ?? '') : '';
            if (!is_string($value) || $value === '') {
                continue;
            }
            $named = is_string($label) || $label instanceof \Stringable;
            $options[] = ['value' => $value, 'label' => $named ? (string) $label : $value];
        }

        return $options;
    }
}
