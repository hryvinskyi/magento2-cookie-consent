<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Source;

use Hryvinskyi\CookieConsent\Api\Data\BarPosition;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * The edges the bar layout can sit on as options of a setting, the value stored as the option's value
 */
class BarPositions implements OptionSourceInterface
{
    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (BarPosition::cases() as $position) {
            $options[] = ['value' => $position->value, 'label' => $this->label($position)];
        }

        return $options;
    }

    /**
     * What the person configuring reads for each value
     *
     * @param BarPosition $position
     * @return Phrase
     */
    private function label(BarPosition $position): Phrase
    {
        return match ($position) {
            BarPosition::Bottom => __('Bottom'),
            BarPosition::Top => __('Top'),
        };
    }
}
