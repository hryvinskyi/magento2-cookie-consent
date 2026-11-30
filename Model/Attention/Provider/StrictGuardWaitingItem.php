<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Attention\Provider;

use Hryvinskyi\CookieConsent\Api\AttentionItemFactoryInterface;
use Hryvinskyi\CookieConsent\Api\AttentionItemProviderInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionSeverity;
use Hryvinskyi\CookieConsent\Api\Data\GuardMode;
use Hryvinskyi\CookieConsent\Model\Config\GuardSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\ReportRowsInterface;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;

/**
 * An error while the strict cookie guard holds back names that wait in the inbox to be declared
 *
 * The guard is strict for the store view asked about, or, for every store view, for at least one of them. The
 * inbox serves every store view, so its waiting names are counted whole. Nothing while the guard is not strict or no
 * name waits.
 */
class StrictGuardWaitingItem implements AttentionItemProviderInterface
{
    public const CODE = 'strict_guard_waiting';
    public const ROUTE = 'hryvinskyi_cookieconsent/observed/index';

    private const SORT_ORDER = 20;

    /**
     * @param GuardSettingsInterface $guard
     * @param StorefrontStoresInterface $stores
     * @param ReportRowsInterface $inbox
     * @param AttentionItemFactoryInterface $items
     */
    public function __construct(
        private readonly GuardSettingsInterface $guard,
        private readonly StorefrontStoresInterface $stores,
        private readonly ReportRowsInterface $inbox,
        private readonly AttentionItemFactoryInterface $items
    ) {
    }

    /**
     * @inheritDoc
     */
    public function items(?int $storeId): array
    {
        if (!$this->isStrict($storeId)) {
            return [];
        }
        $waiting = $this->inbox->countWaiting();
        if ($waiting === 0) {
            return [];
        }
        $title = $waiting === 1
            ? __('1 name is refused until it is declared')
            : __('%1 names are refused until they are declared', $waiting);

        return [$this->items->create(
            self::CODE,
            AttentionSeverity::Error,
            (string) $title,
            (string) __('The cookie guard is strict: a name the declaration does not list is held back.'),
            (string) __('Open Observed'),
            self::ROUTE,
            [],
            self::SORT_ORDER
        )];
    }

    /**
     * Whether the guard is strict for the store view, or for any store view
     *
     * @param int|null $storeId
     * @return bool
     */
    private function isStrict(?int $storeId): bool
    {
        foreach ($storeId === null ? $this->stores->ids() : [$storeId] as $id) {
            if ($this->guard->getMode($id) === GuardMode::Strict) {
                return true;
            }
        }

        return false;
    }
}
