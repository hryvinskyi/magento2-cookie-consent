<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Cron;

use Hryvinskyi\CookieConsent\Api\SnapshotReconcilerInterface;

/**
 * Reconciles the stored snapshots and cached policies with what the stores ask now
 */
class ReconcileSnapshots
{
    /**
     * @param SnapshotReconcilerInterface $reconciler
     */
    public function __construct(private readonly SnapshotReconcilerInterface $reconciler)
    {
    }

    /**
     * Cron entry point
     *
     * @return void
     */
    public function execute(): void
    {
        $this->reconciler->reconcile();
    }
}
