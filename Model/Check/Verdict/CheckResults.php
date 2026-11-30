<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check\Verdict;

use Hryvinskyi\CookieConsent\Model\Check\CheckRun;
use Hryvinskyi\CookieConsent\Model\Check\ResultStatus;

/**
 * Shapes the result of one check: a status, a reason code when skipped, the facts the wizard words it from, and a
 * fix code when a step of the wizard fixes it
 *
 * Results carry codes and facts, never wording.
 *
 * @phpstan-import-type CheckFacts from CheckRun
 * @phpstan-import-type CheckResult from CheckRun
 */
class CheckResults
{
    /** The only fix code: the blocking rules step */
    public const FIX_BLOCKING = 'blocking';

    /**
     * A passed check with its facts
     *
     * @param CheckFacts $facts
     * @return CheckResult
     */
    public function passed(array $facts = []): array
    {
        return ['status' => ResultStatus::Passed->value, 'reason' => '', 'facts' => $facts, 'fix' => ''];
    }

    /**
     * A failed check with its facts and its fix, if a step fixes it
     *
     * @param CheckFacts $facts
     * @param string $fix a fix code, or empty
     * @return CheckResult
     */
    public function failed(array $facts, string $fix = ''): array
    {
        return ['status' => ResultStatus::Failed->value, 'reason' => '', 'facts' => $facts, 'fix' => $fix];
    }

    /**
     * A check that does not apply to the store, with the reason
     *
     * @param string $reason
     * @return CheckResult
     */
    public function skipped(string $reason): array
    {
        return ['status' => ResultStatus::Skipped->value, 'reason' => $reason, 'facts' => [], 'fix' => ''];
    }

    /**
     * A check the run did not get to
     *
     * @return CheckResult
     */
    public function notRun(): array
    {
        return ['status' => ResultStatus::NotRun->value, 'reason' => '', 'facts' => [], 'fix' => ''];
    }
}
