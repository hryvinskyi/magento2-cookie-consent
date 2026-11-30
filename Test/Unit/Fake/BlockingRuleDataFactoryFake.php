<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\BlockingRuleDataFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\RulePatternInterface;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Rule\BlockingRuleData;

/**
 * Builds the real blocking rule, as the container's factory would
 */
class BlockingRuleDataFactoryFake implements BlockingRuleDataFactoryInterface
{
    public function create(
        RulePatternInterface $pattern,
        string $categoryCode,
        string $label = ''
    ): BlockingRuleDataInterface {
        return new BlockingRuleData(new CategoryCodeGrammar(), $pattern, $categoryCode, $label);
    }
}
