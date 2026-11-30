<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Statistics;

/**
 * The lock a counting run takes first, so that a second run started meanwhile returns at once instead of waiting
 *
 * Not what keeps two runs from counting a record twice: that is the watermark's row lock.
 */
interface AggregationLockInterface
{
    /**
     * Take the lock without waiting
     *
     * @return bool whether this caller holds it now
     */
    public function acquire(): bool;

    /**
     * Give the lock back
     *
     * @return void
     */
    public function release(): void;
}
