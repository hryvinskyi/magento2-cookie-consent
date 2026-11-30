<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Api\RuleActivityInterface;
use Psr\Clock\ClockInterface;

/**
 * Deletes, in bounded batches, the rule hit counts no reader looks at any more
 *
 * - a day of rule hits, and a day of hit reports, goes once it lies more than
 *   {@see RuleActivityInterface::MAX_DAYS} days before today: no reader looks further back;
 * - a held-back address goes once it was not reported for {@see RuleActivityInterface::STALE_DAYS} days, which
 *   makes room for the address a rule holds back now.
 *
 * A day is a UTC day. Each kind of deletion runs at most a set number of batches a run, so a run stays short
 * whatever the tables hold; what is left goes on the next run.
 */
class HitPruner implements HitPrunerInterface
{
    public const BATCH_SIZE = 500;
    public const MAX_BATCHES = 100;

    private const SECONDS_PER_DAY = 86400;
    private const DAY_FORMAT = 'Y-m-d';

    /**
     * @param HitPruneRowsInterface $rows
     * @param ClockInterface $clock
     */
    public function __construct(
        private readonly HitPruneRowsInterface $rows,
        private readonly ClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function prune(): int
    {
        $now = $this->clock->now()->getTimestamp();
        $countedBefore = gmdate(self::DAY_FORMAT, $now - RuleActivityInterface::MAX_DAYS * self::SECONDS_PER_DAY);
        $seenBefore = gmdate(self::DAY_FORMAT, $now - RuleActivityInterface::STALE_DAYS * self::SECONDS_PER_DAY);

        return $this->inBatches(fn (): int => $this->rows->deleteHitsBefore($countedBefore, self::BATCH_SIZE))
            + $this->inBatches(fn (): int => $this->rows->deleteReportsBefore($countedBefore, self::BATCH_SIZE))
            + $this->inBatches(fn (): int => $this->rows->deleteSeenBefore($seenBefore, self::BATCH_SIZE));
    }

    /**
     * Run a batch until one deletes less than a full batch, or the batch limit is reached
     *
     * @param callable():int $batch
     * @return int how many were deleted
     */
    private function inBatches(callable $batch): int
    {
        $deleted = 0;
        for ($run = 0; $run < self::MAX_BATCHES; $run++) {
            $count = $batch();
            $deleted += $count;
            if ($count < self::BATCH_SIZE) {
                break;
            }
        }

        return $deleted;
    }
}
