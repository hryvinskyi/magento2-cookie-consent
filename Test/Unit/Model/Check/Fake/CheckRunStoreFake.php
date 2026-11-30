<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake;

use Hryvinskyi\CookieConsent\Model\Check\CheckOutcome;
use Hryvinskyi\CookieConsent\Model\Check\CheckRun;
use Hryvinskyi\CookieConsent\Model\Check\CheckRunStoreInterface;

/**
 * Keeps runs in memory; a change that throws leaves the stored run as it was, as the database's rollback does
 */
class CheckRunStoreFake implements CheckRunStoreInterface
{
    /** @var array<int, CheckRun> */
    public array $runs = [];

    public function add(CheckRun $run, int $now): CheckRun
    {
        foreach ($this->runs as $stored) {
            if ($stored->getStoreId() === $run->getStoreId() && $stored->getStoredOutcome() === CheckOutcome::Running) {
                $stored->stop([], $now);
            }
        }
        $run->identify(count($this->runs) + 1);
        $this->runs[(int) $run->getId()] = $run;

        return $run;
    }

    public function find(int $runId): ?CheckRun
    {
        return isset($this->runs[$runId]) ? clone $this->runs[$runId] : null;
    }

    public function update(int $runId, callable $change): ?CheckRun
    {
        if (!isset($this->runs[$runId])) {
            return null;
        }
        $copy = clone $this->runs[$runId];
        $change($copy);
        $this->runs[$runId] = $copy;

        return clone $copy;
    }

    public function updateByToken(string $tokenHash, callable $change): ?CheckRun
    {
        foreach ($this->runs as $id => $run) {
            if ($run->getTokenHash() === $tokenHash) {
                return $this->update($id, $change);
            }
        }

        return null;
    }

    public function latestFinished(int $storeId): ?CheckRun
    {
        $latest = null;
        foreach ($this->runs as $run) {
            if ($run->getStoreId() === $storeId && $run->getStoredOutcome() === CheckOutcome::Finished) {
                $latest = $run;
            }
        }

        return $latest;
    }

    public function prune(int $before): int
    {
        throw new \LogicException('Pruning is the database\'s.');
    }
}
