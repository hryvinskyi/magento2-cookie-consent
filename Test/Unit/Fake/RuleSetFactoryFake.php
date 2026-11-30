<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\RuleSetFactoryInterface;
use Hryvinskyi\CookieConsent\Api\RuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Rule\RuleSet;

/**
 * Builds the real rule set, as the container's factory would
 */
class RuleSetFactoryFake implements RuleSetFactoryInterface
{
    public function create(array $rules): RuleSetInterface
    {
        return new RuleSet(new RuleMatchFactoryFake(), new RuleSyntaxPoolFake(), $rules);
    }
}
