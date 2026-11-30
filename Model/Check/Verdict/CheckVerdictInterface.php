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
 * One of the six checks, judged from what a run saw
 *
 * Each is an item of the verdicts pool under its check code.
 *
 * @phpstan-import-type CheckResult from CheckRun
 */
interface CheckVerdictInterface
{
    /**
     * The check's result for the run as it stands
     *
     * @param CheckRun $run
     * @return CheckResult
     */
    public function judge(CheckRun $run): array;
}
