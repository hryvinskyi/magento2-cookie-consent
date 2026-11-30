<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * What one of the six checks found
 *
 * A skipped check does not apply to the store and carries a reason code; a check that is not run lacks the reports
 * it needs, because the run ended before it got there.
 */
enum ResultStatus: string
{
    case Passed = 'passed';
    case Failed = 'failed';
    case Skipped = 'skipped';
    case NotRun = 'not_run';
}
