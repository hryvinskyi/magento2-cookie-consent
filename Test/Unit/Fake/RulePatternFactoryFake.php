<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\RulePatternInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\RulePatternFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Rule\RulePattern;

/**
 * Builds the real rule pattern, as the container's factory would
 */
class RulePatternFactoryFake implements RulePatternFactoryInterface
{
    public function create(RuleTarget $target, string $value): RulePatternInterface
    {
        return new RulePattern(new RuleSyntaxPoolFake(), $target, $value);
    }
}
