<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Source;

use Hryvinskyi\CookieConsent\Model\Config\LifetimeRange;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * How long a visitor's choice lasts, as months, each stored as the days the consent lifetime holds
 *
 * Every choice stays within the 400 days a browser keeps a cookie: 6 months is 183 days, 12 months 365, 13 months
 * 395. The lifetime's own backend stays the authority on what may be stored.
 */
class LifetimeChoices implements OptionSourceInterface, UnlistedOptionLabelInterface
{
    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (LifetimeRange::DAYS_BY_MONTHS as $months => $days) {
            $options[] = ['value' => (string) $days, 'label' => __('%1 months', $months)];
        }

        return $options;
    }

    /**
     * @inheritDoc
     */
    public function unlistedLabel(string $stored): Phrase
    {
        return __('%1 days — set outside this page', $stored);
    }
}
