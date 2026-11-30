<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Delivery;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * The delivery modes as options of the setting, the mode's value as the option's value
 */
class DeliveryModes implements OptionSourceInterface
{
    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (DeliveryMode::cases() as $mode) {
            $options[] = ['value' => $mode->value, 'label' => $this->label($mode)];
        }

        return $options;
    }

    /**
     * What the person configuring reads for a mode
     *
     * @param DeliveryMode $mode
     * @return Phrase
     */
    private function label(DeliveryMode $mode): Phrase
    {
        return match ($mode) {
            DeliveryMode::Inline => __('Inline, in every page'),
            DeliveryMode::External => __('External file, loaded before every other script'),
        };
    }
}
