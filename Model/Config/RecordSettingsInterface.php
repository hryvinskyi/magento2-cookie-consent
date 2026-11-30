<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

use Hryvinskyi\CookieConsent\Model\Client\AddressMode;

/**
 * The settings that bound what consent records keep and how fast they may be written, read for one store view
 *
 * A value can reach the configuration without passing the settings form, so nothing read here is trusted: an
 * unknown address mode reads as anonymised, a limit that is not a whole number in its range reads as its default.
 * A limit of 0 means no limit.
 */
interface RecordSettingsInterface
{
    public const DEFAULT_CLIENT_LIMIT = 10;
    public const MAX_CLIENT_LIMIT = 1000;
    public const DEFAULT_STORE_LIMIT = 300;
    public const MAX_STORE_LIMIT = 100000;

    /**
     * What a record keeps of the caller's address
     *
     * @param int $storeId
     * @return AddressMode
     */
    public function getAddressMode(int $storeId): AddressMode;

    /**
     * How many records one caller may cause in a minute, 0 to 1 000; 0 is no limit
     *
     * @param int $storeId
     * @return int
     */
    public function getClientLimitPerMinute(int $storeId): int;

    /**
     * How many records the store view may receive in a minute from all callers together, 0 to 100 000; 0 is no limit
     *
     * @param int $storeId
     * @return int
     */
    public function getStoreLimitPerMinute(int $storeId): int;
}
