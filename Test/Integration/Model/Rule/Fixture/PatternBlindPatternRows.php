<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Fixture;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Model\ResourceModel\RulePatternRows;

/**
 * The pattern table as it answers when another save of the same pattern commits between the check and the insert
 */
class PatternBlindPatternRows extends RulePatternRows
{
    /**
     * @inheritDoc
     */
    public function takenBy(RuleTarget $target, array $patterns, ?int $exceptRuleId): array
    {
        return [];
    }
}
