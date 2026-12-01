<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;

/**
 * Makes the store the provider of the trackers the built-in catalogues named otherwise before the store could be named
 *
 * The platform's catalogue named its trackers after the platform, and this module's catalogue after the module; both
 * are the store's own, set by the store and read by no one else. A tracker of either name with a privacy page was
 * named so on purpose by a person and is kept. Running it again changes nothing.
 */
class StoreProviderBackfill
{
    /**
     * The providers the built-in catalogues gave before the store was their provider
     */
    private const FORMER_NAMES = ['Magento', 'Cookie Consent'];

    /**
     * @param StoreProviderBackfillRowsInterface $rows
     */
    public function __construct(private readonly StoreProviderBackfillRowsInterface $rows)
    {
    }

    /**
     * Rename the former providers to the store
     *
     * @return int how many trackers changed provider
     */
    public function fill(): int
    {
        return $this->rows->rename(self::FORMER_NAMES, TrackerInterface::PROVIDER_STORE);
    }
}
