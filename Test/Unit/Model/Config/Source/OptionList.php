<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * A source model's options as value and label pairs, the label as the person configuring reads it
 */
class OptionList
{
    /**
     * @param OptionSourceInterface $source
     * @return list<array{string, string}>
     */
    public static function pairs(OptionSourceInterface $source): array
    {
        $pairs = [];
        foreach ($source->toOptionArray() as $option) {
            if (!is_array($option)) {
                throw new \UnexpectedValueException('An option is not an array.');
            }
            $value = $option['value'] ?? null;
            $label = $option['label'] ?? null;
            if (!is_scalar($value) || !(is_scalar($label) || $label instanceof \Stringable)) {
                throw new \UnexpectedValueException('An option has no value or no label.');
            }
            $pairs[] = [(string) $value, (string) $label];
        }

        return $pairs;
    }
}
