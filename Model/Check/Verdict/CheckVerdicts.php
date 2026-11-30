<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check\Verdict;

use Hryvinskyi\CookieConsent\Model\Check\CheckRun;

/**
 * Turns what a run saw into the results of every check of the `verdicts` pool, in pool order, by check code
 *
 * The module's pool holds `banner`, `before`, `reject`, `accept`, `record` and `gpc`, in the order the wizard shows
 * them. An item that is not a verdict is a configuration fault and fails loudly.
 *
 * @phpstan-import-type CheckResult from CheckRun
 */
class CheckVerdicts
{
    /**
     * @param array<string,object> $verdicts the checks by code
     */
    public function __construct(private readonly array $verdicts)
    {
    }

    /**
     * The result of every check
     *
     * @param CheckRun $run
     * @return array<string, CheckResult>
     */
    public function judge(CheckRun $run): array
    {
        $results = [];
        foreach ($this->verdicts as $code => $verdict) {
            if (!$verdict instanceof CheckVerdictInterface) {
                throw new \LogicException('The storefront check "' . $code . '" is configured with no verdict.');
            }
            $results[$code] = $verdict->judge($run);
        }

        return $results;
    }
}
