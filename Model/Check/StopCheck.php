<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

use Hryvinskyi\CookieConsent\Model\Check\Verdict\CheckVerdicts;
use Psr\Clock\ClockInterface;

/**
 * Stops the run under its row's lock, judging what it saw
 */
class StopCheck implements StopCheckInterface
{
    /**
     * @param CheckRunStoreInterface $runs
     * @param StorefrontInterface $storefront
     * @param CheckVerdicts $verdicts
     * @param CheckStatusView $view
     * @param ClockInterface $clock
     */
    public function __construct(
        private readonly CheckRunStoreInterface $runs,
        private readonly StorefrontInterface $storefront,
        private readonly CheckVerdicts $verdicts,
        private readonly CheckStatusView $view,
        private readonly ClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function stop(int $runId): array
    {
        $now = $this->clock->now()->getTimestamp();
        $run = $this->runs->update($runId, function (CheckRun $run) use ($now): void {
            $run->stop($this->verdicts->judge($run), $now);
        });
        if ($run === null || !$this->storefront->exists($run->getStoreId())) {
            throw new CheckRefusedException(CheckRefusedException::UNKNOWN_RUN);
        }

        return $this->view->present($run, $now);
    }
}
