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
 * How long consent records are kept, as months, each stored as the days the record retention holds
 *
 * The shortest choice, 13 months, is stored as 400 days: the longest a consent can last, and so the shortest a
 * record, its proof, may be kept. 24 months is 730 days, 36 months 1 095, 60 months 1 826. The retention's own
 * backend stays the authority on what may be stored.
 */
class RetentionChoices implements OptionSourceInterface, UnlistedOptionLabelInterface
{
    /**
     * Months → the days stored for them
     *
     * @var array<int, int>
     */
    private const DAYS_BY_MONTHS = [13 => 400, 24 => 730, 36 => 1095, 60 => 1826];

    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (self::DAYS_BY_MONTHS as $months => $days) {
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
