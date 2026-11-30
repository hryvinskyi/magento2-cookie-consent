<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Cron;

use Hryvinskyi\CookieConsent\Model\Statistics\AggregatorInterface;

/**
 * Counts the consent records recorded since the last run into the statistics
 */
class AggregateStatistics
{
    /**
     * @param AggregatorInterface $aggregator
     */
    public function __construct(private readonly AggregatorInterface $aggregator)
    {
    }

    /**
     * Cron entry point
     *
     * @return void
     */
    public function execute(): void
    {
        $this->aggregator->aggregate();
    }
}
