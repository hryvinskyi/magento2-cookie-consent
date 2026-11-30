<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Source;

use Hryvinskyi\CookieConsent\Model\Client\AddressMode;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * What a consent record keeps of the caller's address, as options of a setting, the mode's value as the option's
 */
class AddressModes implements OptionSourceInterface
{
    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (AddressMode::cases() as $mode) {
            $options[] = ['value' => $mode->value, 'label' => $this->label($mode)];
        }

        return $options;
    }

    /**
     * What the person configuring reads for a mode
     *
     * @param AddressMode $mode
     * @return Phrase
     */
    private function label(AddressMode $mode): Phrase
    {
        return match ($mode) {
            AddressMode::Anonymised => __('Anonymised (the last part of the address set to zero)'),
            AddressMode::Nothing => __('Nothing'),
        };
    }
}
