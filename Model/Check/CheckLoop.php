<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

use Hryvinskyi\CookieConsent\Model\Check\Stage\CheckStageInterface;
use Hryvinskyi\CookieConsent\Model\Check\Verdict\CheckVerdicts;

/**
 * Takes one report into a run and answers the next instruction
 *
 * The report is read for the stage the run waits for and handed to the run, which refuses it when the run no longer
 * runs, has taken all the reports it takes, or waits for another stage. The home page's "before" report may name
 * the first link of its navigation; a link under the home page's path becomes the run's second page. A report that
 * carries an error stops the run with the results of what it saw. After the last step the run finishes with its six
 * results, and the answer is `finish`.
 *
 * The answer says which step the agent goes to (counted from 1), out of how many, which stage its next report
 * carries, and what to do; the answer to the start also hands out the plan.
 *
 * @phpstan-import-type CheckInstruction from CheckStageInterface
 * @phpstan-type CheckPlanShape array{pages: list<string>, settle: int, signal: bool}
 * @phpstan-type CheckAnswer array{
 *     step: int,
 *     steps: int,
 *     next: string,
 *     instruction: CheckInstruction,
 *     plan?: CheckPlanShape
 * }
 */
class CheckLoop
{
    public const FINISH = 'finish';

    /** The error a run stops with when a page of another store view reported to it */
    public const OTHER_STORE = 'other_store';

    /**
     * @param CheckPlan $plan
     * @param ReportReader $reader
     * @param CheckVerdicts $verdicts
     */
    public function __construct(
        private readonly CheckPlan $plan,
        private readonly ReportReader $reader,
        private readonly CheckVerdicts $verdicts
    ) {
    }

    /**
     * Take the report and answer
     *
     * @param CheckRun $run
     * @param array<mixed> $body the report as the agent sent it
     * @param int $now unix seconds
     * @return CheckAnswer
     * @throws CheckMoveRefusedException the run refused the report
     */
    public function answer(CheckRun $run, array $body, int $now): array
    {
        $expected = $this->plan->stepAt($run, $run->getPosition());
        $stage = $expected['stage'] ?? '';
        $report = $this->reader->read($body, $stage === '' ? [] : $this->plan->fields($stage));
        $run->receive($stage, $report, $now);
        if ($report['error'] !== '') {
            $run->stop($this->verdicts->judge($run), $now, $report['error']);

            return $this->finished($run);
        }
        $home = $run->getPages()[0];
        if ($stage === CheckPlan::BEFORE && $report['page'] === $home && str_starts_with($report['nav'], $home)) {
            $run->addPage($report['nav']);
        }
        $run->advance();
        $next = $this->plan->stepAt($run, $run->getPosition());
        if ($next === null) {
            $run->finish($this->verdicts->judge($run), $now);

            return $this->finished($run);
        }
        $answer = [
            'step' => $run->getPosition() + 1,
            'steps' => count($this->plan->steps($run)),
            'next' => $next['stage'],
            'instruction' => $this->plan->instruction($run, $next),
        ];
        if ($stage === CheckPlan::START) {
            $answer['plan'] = $this->shape($run);
        }

        return $answer;
    }

    /**
     * Stop the run because a page of another store view reported to it, and answer the end of the loop
     *
     * The run keeps the results of what it saw before; nothing of the report is taken, since it describes another
     * store view than the one under check.
     *
     * @param CheckRun $run
     * @param int $now unix seconds
     * @return CheckAnswer
     */
    public function servedElsewhere(CheckRun $run, int $now): array
    {
        $run->stop($this->verdicts->judge($run), $now, self::OTHER_STORE);

        return $this->finished($run);
    }

    /**
     * The plan as the agent receives it with the answer to its start
     *
     * @param CheckRun $run
     * @return CheckPlanShape
     */
    public function shape(CheckRun $run): array
    {
        return ['pages' => $run->getPages(), 'settle' => CheckPlan::SETTLE, 'signal' => $run->respectsSignal()];
    }

    /**
     * The answer that ends the loop
     *
     * @param CheckRun $run
     * @return CheckAnswer
     */
    private function finished(CheckRun $run): array
    {
        $steps = count($this->plan->steps($run));

        return ['step' => $steps, 'steps' => $steps, 'next' => '', 'instruction' => ['do' => self::FINISH]];
    }
}
