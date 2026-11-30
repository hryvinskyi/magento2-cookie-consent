<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard;

use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceInterface;
use Hryvinskyi\CookieConsent\Model\Rule\RuleCollector;

/**
 * The sources of the blocking rule source pool, keyed by the code each gives
 *
 * A source whose code cannot be read is passed over here: the rule set already logs and leaves it out. When two give
 * the same code, the first in pool order keeps it, as in the rule set.
 */
class RuleSourceCodes
{
    /**
     * @param RuleCollector $ruleCollector
     */
    public function __construct(private readonly RuleCollector $ruleCollector)
    {
    }

    /**
     * Every source of the pool, keyed by its code, in pool order
     *
     * @return array<string, BlockingRuleSourceInterface>
     */
    public function byCode(): array
    {
        $sources = [];
        foreach ($this->ruleCollector->sources() as $source) {
            try {
                $code = $source->getCode();
            } catch (\Throwable) {
                continue;
            }
            $sources[$code] ??= $source;
        }

        return $sources;
    }
}
