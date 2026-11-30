<?php
/**
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules\Fake;

use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleFake;

/**
 * Creates the unsaved rule a blocking rule factory creates: no id yet, no date
 */
class RuleFactoryFake implements BlockingRuleFactoryInterface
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
