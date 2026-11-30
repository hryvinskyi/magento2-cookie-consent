<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check\Verdict;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Model\Check\CheckPlan;
use Hryvinskyi\CookieConsent\Model\Check\CheckRun;

/**
 * The privacy signal is respected: with the signal simulated, the page decided by the signal, and the notice showed
 * instead of the banner
 *
 * Facts: `method` (the decision's method), `banner` and `notice` (whether each showed). Skipped with `signal_off`
 * where the store does not respect the signal; not run before the signal was simulated.
 */
class GpcVerdict implements CheckVerdictInterface
{
    public const SIGNAL_OFF = 'signal_off';

    /**
     * @param CheckResults $results
     */
    public function __construct(private readonly CheckResults $results)
    {
    }

    /**
     * @inheritDoc
     */
    public function judge(CheckRun $run): array
    {
        if (!$run->respectsSignal()) {
            return $this->results->skipped(self::SIGNAL_OFF);
        }
        $reports = $run->reportsOf(CheckPlan::GPC);
        $report = end($reports);
        if ($report === false) {
            return $this->results->notRun();
        }
        $facts = [
            'method' => $report['consent']['method'],
            'banner' => $report['banner'],
            'notice' => $report['notice'],
        ];
        if ($report['consent']['method'] === DecisionMethod::PrivacySignal->value && $report['notice']
            && !$report['banner']
        ) {
            return $this->results->passed($facts);
        }

        return $this->results->failed($facts);
    }
}
