<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Source;

use Hryvinskyi\CookieConsent\Api\Data\GuardMode;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * The cookie guard modes as options of a setting, the mode's value as the option's value
 */
class GuardModes implements OptionSourceInterface
{
    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (GuardMode::cases() as $mode) {
            $options[] = ['value' => $mode->value, 'label' => $this->label($mode)];
        }

        return $options;
    }

    /**
     * What the person configuring reads for a mode
     *
     * @param GuardMode $mode
     * @return Phrase
     */
    private function label(GuardMode $mode): Phrase
    {
        return match ($mode) {
            GuardMode::Off => __('Off: no cookie is refused'),
            GuardMode::Declared => __('Declared: refuse declared cookies of categories the visitor has not allowed'),
            GuardMode::Strict => __('Strict: also refuse undeclared cookies as the category chosen below'),
        };
    }
}
