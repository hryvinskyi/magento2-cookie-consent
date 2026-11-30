<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake;

use Hryvinskyi\CookieConsent\Model\Client\AddressMode;
use Hryvinskyi\CookieConsent\Model\Config\RecordSettingsInterface;

/**
 * Record settings whose address mode the test sets per store view; the limits are the defaults
 */
class AddressModesFake implements RecordSettingsInterface
{
    /**
     * @param array<int, AddressMode> $modes by store id
     */
    public function __construct(private readonly array $modes)
    {
    }

    public function getAddressMode(int $storeId): AddressMode
    {
        return $this->modes[$storeId] ?? AddressMode::Anonymised;
    }

    public function getClientLimitPerMinute(int $storeId): int
    {
        return self::DEFAULT_CLIENT_LIMIT;
    }

    public function getStoreLimitPerMinute(int $storeId): int
    {
        return self::DEFAULT_STORE_LIMIT;
    }
}
