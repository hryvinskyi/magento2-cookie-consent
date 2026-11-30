<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Cache;

use Hryvinskyi\CookieConsent\Api\PolicyCacheTagInterface;

/**
 * One tag per store: the module's prefix and the store id
 */
class PolicyCacheTag implements PolicyCacheTagInterface
{
    public const PREFIX = 'hryvinskyi_cookie_consent_';

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): string
    {
        return self::PREFIX . $storeId;
    }
}
