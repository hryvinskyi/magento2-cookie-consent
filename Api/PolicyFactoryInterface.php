<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;

/**
 * Creates policies
 *
 * @api
 */
interface PolicyFactoryInterface
{
    /**
     * A policy
     *
     * @param ConsentModel $model
     * @param int $revision 1 to 999 999 999
     * @param int $lifetime seconds, above zero
     * @param list<PolicyCategoryInterface> $categories the active categories in display order
     * @param string $hash
     * @param list<string> $grantedBeforeDecision codes of categories allowed before a choice under opt-in
     * @return PolicyInterface
     * @throws InvalidPolicyException
     */
    public function create(
        ConsentModel $model,
        int $revision,
        int $lifetime,
        array $categories,
        string $hash = '',
        array $grantedBeforeDecision = []
    ): PolicyInterface;
}
