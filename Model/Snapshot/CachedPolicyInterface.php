<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot;

use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;

/**
 * What the module's cache holds for a store's policy, read without building anything
 */
interface CachedPolicyInterface
{
    /**
     * The policy the cache holds for the store, with its hash; null when it holds none that reads back
     *
     * Asks the cache itself, not what this process remembers from earlier, and never builds or stores a policy.
     *
     * @param int $storeId
     * @return PolicyInterface|null
     */
    public function cachedFor(int $storeId): ?PolicyInterface;
}
