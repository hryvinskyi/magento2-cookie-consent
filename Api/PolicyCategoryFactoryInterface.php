<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;

/**
 * Creates policy categories
 *
 * @api
 */
interface PolicyCategoryFactoryInterface
{
    /**
     * A category of a policy
     *
     * @param string $code in the category-code grammar
     * @param bool $essential
     * @param string $name
     * @param string $description
     * @return PolicyCategoryInterface
     * @throws InvalidPolicyException
     */
    public function create(string $code, bool $essential, string $name, string $description): PolicyCategoryInterface;
}
