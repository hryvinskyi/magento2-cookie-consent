<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\RulePatternInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;

/**
 * Creates rule patterns
 *
 * @api
 */
interface RulePatternFactoryInterface
{
    /**
     * A rule pattern; an address pattern's host is lower-cased
     *
     * @param RuleTarget $target
     * @param string $value
     * @return RulePatternInterface
     * @throws InvalidPatternException
     */
    public function create(RuleTarget $target, string $value): RulePatternInterface;
}
