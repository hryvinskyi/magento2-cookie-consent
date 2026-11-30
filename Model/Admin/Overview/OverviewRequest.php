<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Overview;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;
use Magento\Framework\App\RequestInterface;

/**
 * Reads what the Overview's endpoints are asked: the period and the store view, both from the query string
 *
 * `days` is 7, 30 or 90; `store` is a storefront store view's id, or absent or empty for every store view. Anything
 * else is refused with a machine-readable reason (`unknown_period`, `unknown_store`), which the endpoint answers with
 * status 400 and the page words.
 */
class OverviewRequest
{
    public const DAYS = 'days';
    public const STORE = 'store';
    public const UNKNOWN_PERIOD = 'unknown_period';
    public const UNKNOWN_STORE = 'unknown_store';

    /** The periods the page offers, in days */
    public const PERIODS = [7, 30, 90];

    /**
     * @param StorefrontStoresInterface $storefrontStores
     */
    public function __construct(private readonly StorefrontStoresInterface $storefrontStores)
    {
    }

    /**
     * The period asked for
     *
     * @param RequestInterface $request
     * @return int
     * @throws InvalidWizardRequestException
     */
    public function days(RequestInterface $request): int
    {
        $days = $request->getParam(self::DAYS);
        $days = is_string($days) && ctype_digit($days) ? (int) $days : $days;
        if (!is_int($days) || !in_array($days, self::PERIODS, true)) {
            throw new InvalidWizardRequestException(
                self::UNKNOWN_PERIOD,
                'The overview offers periods of 7, 30 or 90 days.'
            );
        }

        return $days;
    }

    /**
     * The store view asked about; null for every store view
     *
     * @param RequestInterface $request
     * @return int|null
     * @throws InvalidWizardRequestException
     */
    public function storeId(RequestInterface $request): ?int
    {
        $store = $request->getParam(self::STORE);
        if ($store === null || $store === '') {
            return null;
        }
        $storeId = is_string($store) && ctype_digit($store) ? (int) $store : $store;
        if (!is_int($storeId) || !$this->storefrontStores->has($storeId)) {
            throw new InvalidWizardRequestException(
                self::UNKNOWN_STORE,
                'The overview is asked about a store view that has no storefront.'
            );
        }

        return $storeId;
    }
}
