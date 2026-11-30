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
 * What happens on the page when a visitor withdraws a category whose scripts already ran, as options of a setting
 *
 * Stored as the flag the consent settings read: 1 reloads the page so that those scripts stop at once, 0 lets them
 * stop from the next page on.
 */
class WithdrawalBehaviours implements OptionSourceInterface
{
    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => '0', 'label' => __('Stop from the next page')],
            ['value' => '1', 'label' => __('Reload the page at once')],
        ];
    }
}
