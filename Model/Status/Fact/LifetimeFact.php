<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status\Fact;

use Hryvinskyi\CookieConsent\Api\ConsentSettingsInterface;
use Hryvinskyi\CookieConsent\Api\StatusFactFactoryInterface;
use Hryvinskyi\CookieConsent\Api\StatusFactProviderInterface;
use Hryvinskyi\CookieConsent\Model\Config\LifetimeRange;

/**
 * How long a visitor's choice lasts: in months when it is one of the lifetimes the settings offer, else in days
 *
 * For every store view at once, the default scope's lifetime is shown.
 */
class LifetimeFact implements StatusFactProviderInterface
{
    public const CODE = 'lifetime';

    /** The store whose settings are the default scope's */
    private const DEFAULT_STORE_ID = 0;

    private const SECONDS_PER_DAY = 86400;

    /**
     * @param ConsentSettingsInterface $settings
     * @param StatusFactFactoryInterface $facts
     */
    public function __construct(
        private readonly ConsentSettingsInterface $settings,
        private readonly StatusFactFactoryInterface $facts
    ) {
    }

    /**
     * @inheritDoc
     */
    public function facts(?int $storeId): array
    {
        $days = intdiv($this->settings->getLifetime($storeId ?? self::DEFAULT_STORE_ID), self::SECONDS_PER_DAY);
        $months = array_search($days, LifetimeRange::DAYS_BY_MONTHS, true);
        $value = $months === false ? __('%1 days', $days) : __('%1 months', $months);

        return [$this->facts->create(self::CODE, (string) __('A choice lasts'), (string) $value)];
    }
}
