<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Source;

use Hryvinskyi\CookieConsent\Api\Data\ButtonStyle;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * The colours of the buttons under the ink look as options of a setting, the value stored as the option's value
 */
class ButtonStyles implements OptionSourceInterface
{
    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (ButtonStyle::cases() as $style) {
            $options[] = ['value' => $style->value, 'label' => $this->label($style)];
        }

        return $options;
    }

    /**
     * What the person configuring reads for each value
     *
     * @param ButtonStyle $style
     * @return Phrase
     */
    private function label(ButtonStyle $style): Phrase
    {
        return match ($style) {
            ButtonStyle::Ink => __('Black and white'),
            ButtonStyle::Own => __('Your colour'),
        };
    }
}
