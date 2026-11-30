<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Source;

use Hryvinskyi\CookieConsent\Api\Data\BannerLayout;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * The banner's layouts as options of a setting, the value stored as the option's value
 */
class BannerLayouts implements OptionSourceInterface
{
    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (BannerLayout::cases() as $layout) {
            $options[] = ['value' => $layout->value, 'label' => $this->label($layout)];
        }

        return $options;
    }

    /**
     * What the person configuring reads for each value; the one wording of a layout in the admin
     *
     * @param BannerLayout $layout
     * @return Phrase
     */
    public function label(BannerLayout $layout): Phrase
    {
        return match ($layout) {
            BannerLayout::Bar => __('Bar'),
            BannerLayout::Box => __('Corner box'),
            BannerLayout::Dialog => __('Centred dialog'),
        };
    }
}
