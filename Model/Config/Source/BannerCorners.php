<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Source;

use Hryvinskyi\CookieConsent\Api\Data\BannerCorner;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * The corners the corner box and the floating button can take as options of a setting, the value stored as the
 * option's value
 */
class BannerCorners implements OptionSourceInterface
{
    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (BannerCorner::cases() as $corner) {
            $options[] = ['value' => $corner->value, 'label' => $this->label($corner)];
        }

        return $options;
    }

    /**
     * What the person configuring reads for each value
     *
     * @param BannerCorner $corner
     * @return Phrase
     */
    private function label(BannerCorner $corner): Phrase
    {
        return match ($corner) {
            BannerCorner::End => __('End'),
            BannerCorner::Start => __('Start'),
        };
    }
}
