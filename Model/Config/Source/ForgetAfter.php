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
 * After how many days without a sighting a waiting observed name is forgotten, as options of a setting
 *
 * The inbox's own backend stays the authority on what may be stored.
 */
class ForgetAfter implements OptionSourceInterface, UnlistedOptionLabelInterface
{
    /** @var list<int> */
    private const DAYS = [7, 30, 90];

    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (self::DAYS as $days) {
            $options[] = ['value' => (string) $days, 'label' => __('%1 days without a sighting', $days)];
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
