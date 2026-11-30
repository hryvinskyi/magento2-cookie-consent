<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Statistics;

/**
 * The highest record id the statistics have counted, held under a database row lock while a run counts
 *
 * Both methods join the transaction the default connection is in, and claim() must be called inside one: the
 * claim lasts until that transaction ends.
 */
interface WatermarkInterface
{
    /**
     * Lock the watermark for the current transaction and return it; 0 before anything was counted
     *
     * Another transaction that claims it waits until this one ends, and then reads what this one committed.
     *
     * @return int
     * @throws \LogicException when no transaction is open, since a claim outside one would hold nothing
     */
    public function claim(): int;

    /**
     * Record that every record up to this id is counted
     *
     * @param int $recordId
     * @return void
     */
    public function moveTo(int $recordId): void;
}
