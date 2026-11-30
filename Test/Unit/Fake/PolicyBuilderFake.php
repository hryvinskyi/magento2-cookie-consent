<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Model\Policy\PolicyBuilderInterface;

/**
 * Hands out the policy it was given for every store, and counts the builds
 */
class PolicyBuilderFake implements PolicyBuilderInterface
{
    /**
     * @var list<int>
     */
    public array $builds = [];

    /**
     * @param PolicyInterface $policy
     */
    public function __construct(public PolicyInterface $policy)
    {
    }

    public function build(int $storeId): PolicyInterface
    {
        $this->builds[] = $storeId;

        return $this->policy;
    }
}
