<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;

/**
 * Hands out the policy it was given for every store, and records which stores were asked for
 */
class StorefrontPolicyFake implements StorefrontPolicyInterface
{
    /**
     * @var list<int>
     */
    public array $asked = [];

    public function __construct(public PolicyInterface $policy)
    {
    }

    public function forStore(int $storeId): PolicyInterface
    {
        $this->asked[] = $storeId;

        return $this->policy;
    }
}
