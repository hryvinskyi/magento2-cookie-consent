<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Cron;

use Hryvinskyi\CookieConsent\Model\Check\CheckRunStoreInterface;
use Psr\Clock\ClockInterface;

/**
 * Deletes storefront check runs older than 30 days, keeping each store's newest finished run, so the last check a
 * store had stays readable however long ago it ran
 */
class PruneCheckRuns
{
    /** How long a run is kept, in seconds */
    public const KEEP = 2592000;

    /**
     * @param CheckRunStoreInterface $runs
     * @param ClockInterface $clock
     */
    public function __construct(
        private readonly CheckRunStoreInterface $runs,
        private readonly ClockInterface $clock
    ) {
    }

    /**
     * Prune the runs
     *
     * @return void
     */
    public function execute(): void
    {
        $this->runs->prune($this->clock->now()->getTimestamp() - self::KEEP);
    }
}
