<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Records\Fake;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * The options a setting offers, as given, values of either kind a source writes
 */
class OptionsFake implements OptionSourceInterface
{
    /**
     * @param list<array{value: string|int, label: string}> $options
     */
    public function __construct(private readonly array $options = [])
    {
    }

    /**
     * @return list<array{value: string|int, label: string}>
     */
    public function toOptionArray(): array
    {
        return $this->options;
    }
}
