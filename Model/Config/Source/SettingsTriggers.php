<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Source;

use Hryvinskyi\CookieConsent\Api\Data\SettingsTrigger;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * The ways a visitor reopens their choice as options of a setting, the value stored as the option's value
 */
class SettingsTriggers implements OptionSourceInterface
{
    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (SettingsTrigger::cases() as $trigger) {
            $options[] = ['value' => $trigger->value, 'label' => $this->label($trigger)];
        }

        return $options;
    }

    /**
     * What the person configuring reads for each value
     *
     * @param SettingsTrigger $trigger
     * @return Phrase
     */
    private function label(SettingsTrigger $trigger): Phrase
    {
        return match ($trigger) {
            SettingsTrigger::Float => __('Floating button'),
            SettingsTrigger::Footer => __('Link in the footer'),
        };
    }
}
