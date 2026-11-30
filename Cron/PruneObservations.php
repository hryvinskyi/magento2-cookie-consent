<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Cron;

use Hryvinskyi\CookieConsent\Model\Observation\PrunerInterface;

/**
 * Removes the observations the inbox no longer needs
 */
class PruneObservations
{
    /**
     * @param PrunerInterface $pruner
     */
    public function __construct(private readonly PrunerInterface $pruner)
    {
    }

    /**
     * Cron entry point
     *
     * @return void
     */
    public function execute(): void
    {
        $this->pruner->prune();
    }
}
