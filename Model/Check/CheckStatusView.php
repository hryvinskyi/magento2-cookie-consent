<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

use Hryvinskyi\CookieConsent\Model\Check\Verdict\CheckVerdicts;

/**
 * A run as the admin endpoints answer it
 *
 * The outcome is read at the moment of asking, so a run that waited too long says `timed_out`. A run that ended has
 * the results it stored; a running or timed-out one is judged from what it saw so far. `stale` says whether the
 * store's settings fingerprint changed since a finished run started; a run that did not finish is never stale.
 * `visited` names the pages the agent reported from or the server reached. Times are ISO 8601 in UTC.
 *
 * @phpstan-import-type CheckResult from CheckRun
 * @phpstan-type CheckStatusShape array{
 *     run_id: int,
 *     store_id: int,
 *     outcome: string,
 *     stage: string,
 *     step: int,
 *     steps: int,
 *     pages: list<string>,
 *     visited: list<string>,
 *     results: array<string, CheckResult>,
 *     stale: bool,
 *     error: string,
 *     created_at: string,
 *     reported_at: string|null,
 *     finished_at: string|null
 * }
 */
class CheckStatusView
{
    private const ISO_8601_UTC = 'Y-m-d\TH:i:s\Z';

    /**
     * @param CheckPlan $plan
     * @param CheckVerdicts $verdicts
     * @param CheckFingerprintInterface $fingerprint
     */
    public function __construct(
        private readonly CheckPlan $plan,
        private readonly CheckVerdicts $verdicts,
        private readonly CheckFingerprintInterface $fingerprint
    ) {
    }

    /**
     * The run's status at a moment
     *
     * @param CheckRun $run
     * @param int $now unix seconds
     * @return CheckStatusShape
     */
    public function present(CheckRun $run, int $now): array
    {
        $outcome = $run->outcomeAt($now);
        $steps = count($this->plan->steps($run));
        $results = $run->getResults();

        return [
            'run_id' => (int) $run->getId(),
            'store_id' => $run->getStoreId(),
            'outcome' => $outcome->value,
            'stage' => $this->plan->stepAt($run, $run->getPosition())['stage'] ?? CheckLoop::FINISH,
            'step' => min($run->getPosition() + 1, $steps),
            'steps' => $steps,
            'pages' => $run->getPages(),
            'visited' => $this->visited($run),
            'results' => $results === [] ? $this->verdicts->judge($run) : $results,
            'stale' => $outcome === CheckOutcome::Finished
                && $this->fingerprint->of($run->getStoreId()) !== $run->getFingerprint(),
            'error' => $run->getError(),
            'created_at' => gmdate(self::ISO_8601_UTC, $run->getCreatedAt()),
            'reported_at' => $this->time($run->getReportedAt()),
            'finished_at' => $this->time($run->getFinishedAt()),
        ];
    }

    /**
     * The pages the agent reported from or the server reached, in the order first seen
     *
     * @param CheckRun $run
     * @return list<string>
     */
    private function visited(CheckRun $run): array
    {
        $pages = array_column($run->getReports(), 'page');
        foreach ($run->getServerPages() as $page) {
            if ($page['reached']) {
                $pages[] = $page['page'];
            }
        }

        return array_values(array_unique(array_filter($pages, static fn (string $page): bool => $page !== '')));
    }

    /**
     * A moment in ISO 8601, UTC; null for none
     *
     * @param int|null $time
     * @return string|null
     */
    private function time(?int $time): ?string
    {
        return $time === null ? null : gmdate(self::ISO_8601_UTC, $time);
    }
}
