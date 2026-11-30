<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Model\Snapshot\CachedPolicyInterface;

/**
 * A cache that holds the policies it was given, by store
 */
class CachedPolicyFake implements CachedPolicyInterface
{
    /**
     * @param array<int, PolicyInterface> $policies
     */
    public function __construct(public array $policies = [])
    {
    }

    public function cachedFor(int $storeId): ?PolicyInterface
    {
        return $this->policies[$storeId] ?? null;
    }
}
