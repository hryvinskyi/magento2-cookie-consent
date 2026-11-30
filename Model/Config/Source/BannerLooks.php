<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Source;

use Hryvinskyi\CookieConsent\Api\Data\BannerLook;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * The looks of the banner as options of a setting, the value stored as the option's value
 */
class BannerLooks implements OptionSourceInterface
{
    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (BannerLook::cases() as $look) {
            $options[] = ['value' => $look->value, 'label' => $this->label($look)];
        }

        return $options;
    }

    /**
     * What the person configuring reads for each value
     *
     * @param BannerLook $look
     * @return Phrase
     */
    private function label(BannerLook $look): Phrase
    {
        return match ($look) {
            BannerLook::Ink => __('Ink'),
            BannerLook::Contrast => __('Contrast'),
            BannerLook::Paper => __('Paper'),
        };
    }
}
