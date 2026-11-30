<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\TrackerTextInterface;

/**
 * Creates the text values a tracker holds
 */
interface TrackerTextFactoryInterface
{
    /**
     * A text for one store view, or the default text for store 0
     *
     * @param int $storeId
     * @param string $purpose
     * @param string $retention
     * @return TrackerTextInterface
     */
    public function create(int $storeId, string $purpose, string $retention): TrackerTextInterface;
}
