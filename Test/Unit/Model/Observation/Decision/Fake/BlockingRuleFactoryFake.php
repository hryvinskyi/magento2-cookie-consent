<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Decision\Fake;

use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleFake;

/**
 * Creates unsaved blocking rule fakes, as the factory fixes target and origin
 */
class BlockingRuleFactoryFake implements BlockingRuleFactoryInterface
{
    public function create(
        RuleTarget $target,
        string $pattern,
        string $categoryCode,
        string $label = '',
        bool $active = true,
        RuleOrigin $origin = RuleOrigin::Hand
    ): BlockingRuleInterface {
        return new BlockingRuleFake($target, $pattern, $categoryCode, $label, $active, null, $origin);
    }
}
