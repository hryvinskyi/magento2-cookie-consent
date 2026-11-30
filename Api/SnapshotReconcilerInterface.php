<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * Brings the stored snapshots and the cached policies in line with what the stores ask now
 *
 * A language pack, a configuration value or a translation that arrives by deployment changes what a store asks
 * without anyone announcing a policy change. For each store where the module is on, a run stores the snapshot of
 * what the store asks now, and when the store's cached policy carries another hash, announces a change for that
 * store, so its cached policy and every cached page that printed it are dropped. A run that announced anything
 * flushes once at its end. A store that fails is logged and the others still run.
 *
 * @api
 */
interface SnapshotReconcilerInterface
{
    /**
     * Reconcile every storefront store where the module is on
     *
     * @return void
     */
    public function reconcile(): void;
}
