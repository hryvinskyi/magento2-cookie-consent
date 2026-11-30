<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Source;

use Hryvinskyi\CookieConsent\Api\Data\CornerShape;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * The shapes of the banner's corners as options of a setting, the value stored as the option's value
 */
class CornerShapes implements OptionSourceInterface
{
    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (CornerShape::cases() as $shape) {
            $options[] = ['value' => $shape->value, 'label' => $this->label($shape)];
        }

        return $options;
    }

    /**
     * What the person configuring reads for each value
     *
     * @param CornerShape $shape
     * @return Phrase
     */
    private function label(CornerShape $shape): Phrase
    {
        return match ($shape) {
            CornerShape::Square => __('Square'),
            CornerShape::Soft => __('Soft'),
            CornerShape::Round => __('Round'),
        };
    }
}
