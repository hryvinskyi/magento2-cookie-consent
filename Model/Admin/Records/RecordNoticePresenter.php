<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Records;

use Hryvinskyi\CookieConsent\Api\RecordKeepingInterface;
use Hryvinskyi\CookieConsent\Model\Admin\StoreViewsInterface;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * The facts of the notice under the Records page's list: how long a record is kept, what it keeps of the visitor's
 * address in each store view, and whether it keeps the user agent — as the settings say them now
 *
 * `{"retentionDays": n, "retentionPeriod": the offered retention choice's own words for those days ("24 months"), or
 * null when the days are not one of the offered choices, "address": {"all": the mode every store view agrees on or
 * null when they differ, "stores": [{"id": n, "mode": "anonymised|nothing"}]}, "userAgent": bool}`. The page composes
 * the sentence for the store view picked; nothing of it is fixed text.
 *
 * @phpstan-type StoreAddress array{id: int, mode: string|null}
 * @phpstan-type NoticeFacts array{
 *     retentionDays: int,
 *     retentionPeriod: string|null,
 *     address: array{all: string|null, stores: list<StoreAddress>},
 *     userAgent: bool
 * }
 */
class RecordNoticePresenter
{
    /**
     * @param RecordKeepingInterface $keeping
     * @param StoreViewsInterface $storeViews
     * @param OptionSourceInterface $retentionChoices the retention periods the settings offer, the days as the value
     */
    public function __construct(
        private readonly RecordKeepingInterface $keeping,
        private readonly StoreViewsInterface $storeViews,
        private readonly OptionSourceInterface $retentionChoices
    ) {
    }

    /**
     * The notice's facts
     *
     * @return NoticeFacts
     */
    public function notice(): array
    {
        $days = $this->keeping->getRetentionDays();
        $stores = [];
        foreach ($this->storeViews->all() as $view) {
            $stores[] = ['id' => $view['id'], 'mode' => $this->keeping->getAddressMode($view['id'])];
        }

        return [
            'retentionDays' => $days,
            'retentionPeriod' => $this->offeredPeriod($days),
            'address' => ['all' => $this->keeping->getAddressMode(null), 'stores' => $stores],
            'userAgent' => $this->keeping->keepsUserAgent(),
        ];
    }

    /**
     * The words of the offered retention choice that stores exactly these days; null when none does
     *
     * @param int $days
     * @return string|null
     */
    private function offeredPeriod(int $days): ?string
    {
        foreach ($this->retentionChoices->toOptionArray() as $option) {
            $value = is_array($option) ? ($option['value'] ?? null) : null;
            if (!is_array($option) || !(is_string($value) || is_int($value)) || (string) $value !== (string) $days) {
                continue;
            }
            $label = $option['label'] ?? null;
            if ((is_string($label) || $label instanceof \Stringable) && (string) $label !== '') {
                return (string) $label;
            }
        }

        return null;
    }
}
