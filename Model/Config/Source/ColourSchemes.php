<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Source;

use Hryvinskyi\CookieConsent\Api\Data\ColourScheme;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * The banner's colour schemes as options of a setting, the value stored as the option's value
 */
class ColourSchemes implements OptionSourceInterface
{
    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (ColourScheme::cases() as $scheme) {
            $options[] = ['value' => $scheme->value, 'label' => $this->label($scheme)];
        }

        return $options;
    }

    /**
     * What the person configuring reads for each value
     *
     * @param ColourScheme $scheme
     * @return Phrase
     */
    private function label(ColourScheme $scheme): Phrase
    {
        return match ($scheme) {
            ColourScheme::Light => __('Light'),
            ColourScheme::Dark => __('Dark'),
            ColourScheme::Auto => __('Follow the device'),
        };
    }
}
