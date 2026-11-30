<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Overview\Fake;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Names categories as the options the test sets
 */
class CategoryOptionsFake implements OptionSourceInterface
{
    /**
     * @param array<string, string> $names code → label
     */
    public function __construct(private readonly array $names = [])
    {
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach ($this->names as $code => $label) {
            $options[] = ['value' => $code, 'label' => $label];
        }

        return $options;
    }
}
