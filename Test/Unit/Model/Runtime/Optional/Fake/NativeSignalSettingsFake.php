<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional\Fake;

use Hryvinskyi\CookieConsent\Model\Config\NativeSignalSettingsInterface;

/**
 * The native signal's settings, the same for every store
 */
class NativeSignalSettingsFake implements NativeSignalSettingsInterface
{
    /**
     * @param bool $restrictionMode
     * @param int $lifetime
     * @param list<string> $codes
     */
    public function __construct(
        public bool $restrictionMode = true,
        public int $lifetime = 31536000,
        public array $codes = []
    ) {
    }

    public function isRestrictionModeOn(int $storeId): bool
    {
        return $this->restrictionMode;
    }

    public function getRestrictionLifetime(int $storeId): int
    {
        return $this->lifetime;
    }

    public function getCategoryCodes(int $storeId): array
    {
        return $this->codes;
    }
}
