<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * Which share of visits looks for undeclared storage names and reports them, as options of a setting
 *
 * The value stored is the share from 0 to 1 the inbox's settings read.
 */
class ReportShares implements OptionSourceInterface, UnlistedOptionLabelInterface
{
    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => '1', 'label' => __('Every visit')],
            ['value' => '0.1', 'label' => __('1 in 10 visits')],
            ['value' => '0.01', 'label' => __('1 in 100 visits')],
        ];
    }

    /**
     * @inheritDoc
     */
    public function unlistedLabel(string $stored): Phrase
    {
        return __('A share of %1 — set outside this page', $stored);
    }
}
