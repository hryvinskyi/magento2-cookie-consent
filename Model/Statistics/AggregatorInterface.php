<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Statistics;

/**
 * Counts the consent records not counted yet into the statistics
 */
interface AggregatorInterface
{
    /**
     * Run one bounded counting run; what is left goes on the next run
     *
     * @return int how many records this run counted; 0 when another run holds the lock
     */
    public function aggregate(): int;
}
