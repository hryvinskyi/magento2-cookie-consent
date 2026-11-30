<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Source;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * The consent models as options of a setting, the model's value as the option's value
 */
class ConsentModels implements OptionSourceInterface
{
    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (ConsentModel::cases() as $model) {
            $options[] = ['value' => $model->value, 'label' => $this->label($model)];
        }

        return $options;
    }

    /**
     * What the person configuring reads for a model
     *
     * @param ConsentModel $model
     * @return Phrase
     */
    private function label(ConsentModel $model): Phrase
    {
        return match ($model) {
            ConsentModel::OptIn => __('Ask before anything optional runs (opt-in)'),
            ConsentModel::OptOut => __('Allow until the visitor refuses (opt-out)'),
            ConsentModel::Notice => __('Inform only (notice)'),
        };
    }
}
