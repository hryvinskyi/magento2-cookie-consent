<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake;

use Hryvinskyi\CookieConsent\Model\Client\AddressMode;
use Hryvinskyi\CookieConsent\Model\Config\RecordSettingsInterface;

/**
 * The same record settings for every store
 */
class RecordSettingsFake implements RecordSettingsInterface
{
    public function __construct(
        public int $clientLimit = 10,
        public int $storeLimit = 300,
        public AddressMode $addressMode = AddressMode::Anonymised
    ) {
    }

    public function getAddressMode(int $storeId): AddressMode
    {
        return $this->addressMode;
    }

    public function getClientLimitPerMinute(int $storeId): int
    {
        return $this->clientLimit;
    }

    public function getStoreLimitPerMinute(int $storeId): int
    {
        return $this->storeLimit;
    }
}
